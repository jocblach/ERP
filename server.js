// REMOVED: Node/Express server migrated to PHP.
// This file kept as placeholder. The application backend now runs with PHP (index.php, db.php, etc.).
// You can safely delete this file if you no longer need Node-related artifacts.
if (TWILIO_SID && TWILIO_TOKEN) {
    const twilio = require('twilio');
    twilioClient = twilio(TWILIO_SID, TWILIO_TOKEN);
}

const app = express();
const PORT = process.env.PORT || 3000;

app.set('views', path.join(__dirname, 'views'));
app.set('view engine', 'ejs');
app.use(express.static(path.join(__dirname, 'public')));
app.use(bodyParser.urlencoded({ extended: false }));

// Helpers
function addOneMonth(dateStr) {
    const d = new Date(dateStr);
    // setMonth handles year rollover
    d.setMonth(d.getMonth() + 1);
    return d.toISOString().slice(0, 10);
}
function daysLeft(endDateStr) {
    const today = new Date();
    const end = new Date(endDateStr + 'T23:59:59');
    const msPerDay = 1000 * 60 * 60 * 24;
    return Math.ceil((end - today) / msPerDay);
}

// Routes
app.get('/', async (req, res) => {
    const clients = await db.getClients();
    const clientsWithDays = clients.map(c => {
        const d = daysLeft(c.endDate);
        // estado: >12 verde, 7-12 amarillo, <=6 rojo
        let status = 'neutral';
        if (d > 12) status = 'green';
        else if (d > 6) status = 'yellow';
        else status = 'red';
        return { ...c, daysLeft: d, status };
    });
    res.render('index', { clients: clientsWithDays });
});

// Exportar datos como CSV (compatible con Excel)
app.get('/export/csv', async (req, res) => {
    const clients = await db.getClients();
    const clientsWithDays = clients.map(c => ({ ...c, daysLeft: daysLeft(c.endDate) }));

    // Cabeceras CSV
    const headers = ['ID', 'Nombre', 'DNI', 'Teléfono', 'Visitas', 'Inicio', 'Fin', 'DíasRestantes', 'CreadoEn'];
    const escape = (v) => {
        if (v === null || v === undefined) return '';
        const s = String(v);
        // doble comillas internas
        return '"' + s.replace(/"/g, '""') + '"';
    };

    const rows = [headers.join(',')];
    clientsWithDays.forEach((c, idx) => {
        const r = [
            idx + 1,
            escape(c.name),
            escape(c.dni),
            escape(c.phone),
            c.visits || 0,
            escape(c.startDate),
            escape(c.endDate),
            c.daysLeft,
            escape(c.createdAt || '')
        ];
        rows.push(r.join(','));
    });

    const csv = rows.join('\r\n');
    const filename = `clientes_${new Date().toISOString().slice(0, 10)}.csv`;
    res.setHeader('Content-Type', 'text/csv; charset=utf-8');
    res.setHeader('Content-Disposition', `attachment; filename="${filename}"`);
    res.send(csv);
});

// Exportar reporte tipo tablero en PDF
app.get('/export/pdf', async (req, res) => {
    const clients = await db.getClients();
    const clientsWithDays = clients.map(c => {
        const d = daysLeft(c.endDate);
        let status = 'neutral';
        if (d > 12) status = 'green';
        else if (d > 6) status = 'yellow';
        else status = 'red';
        return { ...c, daysLeft: d, status };
    });

    const now = new Date();
    const filename = `reporte_clientes_${now.toISOString().slice(0, 10)}.pdf`;
    res.setHeader('Content-Type', 'application/pdf');
    res.setHeader('Content-Disposition', `attachment; filename="${filename}"`);

    const doc = new PDFDocument({ size: 'A4', margin: 40 });
    doc.pipe(res);

    // Título
    doc.fontSize(18).text('Reporte de Clientes - Tablero', { align: 'center' });
    doc.moveDown(0.5);

    // Fecha de descarga (en locale español)
    doc.fontSize(10).text(`Fecha de descarga: ${now.toLocaleString('es-ES')}`, { align: 'right' });
    doc.moveDown(0.8);

    // Leyenda de colores
    const legendX = doc.x;
    const legendY = doc.y;
    const circleR = 6;
    const colors = { green: '#28a745', yellow: '#ffc107', red: '#dc3545' };
    doc.fontSize(11).text('Leyenda: ', legendX, legendY);
    let lx = doc.x + 50;
    Object.entries(colors).forEach(([key, col]) => {
        doc.circle(lx, legendY + 5, circleR).fill(col).stroke();
        doc.fillColor('black').text(` ${key === 'green' ? '>12 días' : key === 'yellow' ? '7-12 días' : '≤6 días'}`, lx + 10, legendY, { continued: false });
        lx += 120;
    });
    doc.moveDown(1.4);

    // Cuerpo: lista estilo tablero
    doc.fontSize(11);
    const startY = doc.y;
    for (let i = 0; i < clientsWithDays.length; i++) {
        const c = clientsWithDays[i];
        // Comprobar salto de página
        if (doc.y > doc.page.height - 80) doc.addPage();

        // Dibujar círculo de estado
        const y = doc.y + 6; // ajustar vertical
        const color = c.status === 'green' ? colors.green : c.status === 'yellow' ? colors.yellow : colors.red;
        doc.circle(doc.x + 6, y, 6).fill(color).stroke();

        // Texto de la fila
        const textX = doc.x + 20;
        const line = `${i + 1}. ${c.name} (${c.dni}) — ${c.phone} — Visitas: ${c.visits || 0} — ${c.startDate} → ${c.endDate} — ${c.daysLeft} días`;
        doc.fillColor('black').fontSize(10).text(line, textX, doc.y, { continued: false, width: doc.page.width - doc.page.margins.left - doc.page.margins.right - 40 });
        doc.moveDown(0.8);
    }

    doc.end();
});

app.post('/clients', async (req, res) => {
    const { name, dni, phone, visits, startDate } = req.body;
    if (!name || !dni || !phone || !startDate) {
        return res.status(400).send('Faltan datos obligatorios');
    }
    const endDate = addOneMonth(startDate);
    await db.addClient({ name, dni, phone, visits: visits || 0, startDate, endDate });
    res.redirect('/');
});

app.post('/send/:id', async (req, res) => {
    const id = req.params.id;
    const client = await db.getClientById(id);
    if (!client) return res.status(404).send('Cliente no encontrado');

    const message = `Hola ${client.name}, tu membresía vence el ${client.endDate}. ¿Deseas renovarla?`;

    // If Twilio configured, send via Twilio WhatsApp API
    if (twilioClient && TWILIO_WHATSAPP_FROM) {
        try {
            await twilioClient.messages.create({
                from: TWILIO_WHATSAPP_FROM,
                to: `whatsapp:${client.phone}`,
                body: message
            });
            return res.redirect('/');
        } catch (err) {
            console.error('Error enviando por Twilio:', err.message);
            return res.status(500).send('Error enviando mensaje vía Twilio: ' + err.message);
        }
    }

    // Otherwise open WhatsApp link (manual send)
    const text = qs.escape(message);
    const phoneParam = client.phone.replace(/[^0-9+]/g, '');
    const waUrl = `https://api.whatsapp.com/send?phone=${phoneParam}&text=${text}`;
    res.redirect(waUrl);
});

// Eliminar cliente
app.post('/clients/delete/:id', async (req, res) => {
    const id = req.params.id;
    try {
        if (!db.deleteClient) {
            return res.status(500).send('Operación no soportada por el adaptador de DB');
        }
        await db.deleteClient(id);
        res.redirect('/');
    } catch (err) {
        console.error('Error eliminando cliente:', err.message);
        res.status(500).send('Error eliminando cliente');
    }
});

// Simple API to trigger automatic sending for expiring clients (for localhost testing)
app.post('/auto-send', async (req, res) => {
    if (!twilioClient) return res.status(400).send('Twilio no configurado. Para envíos automáticos configure variables de entorno.');
    const expiring = await db.getExpiringClients(3); // <=3 días
    const results = [];
    for (const c of expiring) {
        try {
            await twilioClient.messages.create({
                from: TWILIO_WHATSAPP_FROM,
                to: `whatsapp:${c.phone}`,
                body: `Hola ${c.name}, tu membresía vence el ${c.endDate}. ¿Deseas renovarla?`
            });
            results.push({ id: c.id, status: 'sent' });
        } catch (err) {
            results.push({ id: c.id, status: 'error', error: err.message });
        }
    }
    res.json(results);
});

// Cron job: check daily at 09:00 server time and send messages via Twilio if configured
if (twilioClient && TWILIO_WHATSAPP_FROM) {
    cron.schedule('0 9 * * *', async () => {
        console.log('Cron: buscando membresías por vencer...');
        const expiring = await db.getExpiringClients(3);
        for (const c of expiring) {
            try {
                await twilioClient.messages.create({
                    from: TWILIO_WHATSAPP_FROM,
                    to: `whatsapp:${c.phone}`,
                    body: `Hola ${c.name}, tu membresía vence el ${c.endDate}. ¿Deseas renovarla?`
                });
                console.log(`Enviado a ${c.phone}`);
            } catch (err) {
                console.error('Error enviando cron a', c.phone, err.message);
            }
        }
    });
}

// Inicializar DB y arrancar
(async () => {
    await db.init();
    app.listen(PORT, () => console.log(`Servidor escuchando en http://localhost:${PORT}`));
})();
