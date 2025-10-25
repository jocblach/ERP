# ERP Simple

Aplicación mínima de ERP para gestionar clientes y notificar por WhatsApp cuando la membresía está por vencer.

Características
- Agregar cliente: nombre, DNI, teléfono, visitas, inicio de membresía.
- Fin de membresía: calculado automáticamente (1 mes desde inicio).
- Botón "Enviar WSP": abre WhatsApp con mensaje prellenado (envío manual) o envía automáticamente si configuras Twilio.
- Cron opcional: envío automático diario usando Twilio (si está configurado).

Requisitos
- Node.js 16+ y npm

Instalación local

1. Copia el proyecto y en la carpeta raíz ejecuta:

```powershell
npm install
npm start
```

2. Abre http://localhost:3000/

Variables de entorno opcionales (para envío automático con Twilio)
- TWILIO_SID
- TWILIO_TOKEN
- TWILIO_WHATSAPP_FROM  (ej: "whatsapp:+1415xxxxxxx")

Despliegue en Hostinger

Hostinger ofrece distintos tipos de hosting. Opciones recomendadas:

- Hostinger Cloud (con soporte para Node.js) o VPS: despliegue completo con Node.js y PM2.
  1. Sube los archivos al servidor (Git, SFTP o File Manager).
  2. En Hostinger configura la app Node.js (en hPanel) o instala Node.js y usa PM2.
  3. Establece las variables de entorno en el panel y asegúrate de instalar dependencias con `npm install`.

- Hosting compartido (solo PHP): si no tienes Cloud/VPS en Hostinger, puedes usar otra máquina (por ejemplo un VPS) o convertir la app a PHP. La forma más simple es usar un VPS/Cloud o un servicio de Node.js.

WhatsApp: limitaciones y opciones

- No es posible enviar mensajes "sin interacción" desde WhatsApp regular. Para envío automático necesitas WhatsApp Business API o un proveedor como Twilio (servicio pago y verificación).
- Sin Twilio: la app genera un enlace `https://api.whatsapp.com/send?phone=...&text=...` que abre el chat y prellena el mensaje; el usuario debe confirmar el envío.

Siguientes pasos
- Si quieres que configure el envío automático por Twilio, proporciona las credenciales o indícame si quieres instrucciones para crear una cuenta Twilio y configurar WhatsApp.
- Si deseas despliegue paso a paso en tu cuenta Hostinger, dime qué plan tienes (Cloud/VPS/Compartido) y te doy instrucciones detalladas.
