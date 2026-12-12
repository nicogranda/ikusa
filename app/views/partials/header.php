<?php

$page = $_GET['page'] ?? 'home';

/*
|--------------------------------------------------------------------------
| Páginas con logo y menú oscuros
|--------------------------------------------------------------------------
*/
$darkHeaderPages = [
    'contact',
    'admin',
    'rfq',
    'lead',
    'sitemap',
    'scraper',

    // Legal (valores reales según .htaccess)
    'legal/aviso-legal',
    'legal/politica-de-cookies',
    'legal/politica-de-proteccion-de-datos',
    'legal/terminos-y-condiciones',
    'legal/condiciones-para-sitio-web',
    'legal/condiciones-marketing-digital',
    'marketing-terms',
    'legal/posicionamiento-seo',
    'legal/propuesta-de-branding',

    'marketing-donostia',
    'logos',
    'merchandising',
    'cards',

    'desarrollo-web',
    'diseno-grafico',
    'agencia-de-marketing',

    'marketing-digital',
    'marketing-digital-irun',
     
    'proyectos',
    'avalon-estetic',
    'petit-cafe',
    'porlamar',
    'maleta-chic',
    'la-ex-cocteleria',
    'borjas-design',
    
    
];

$headerClass = in_array($page, $darkHeaderPages)
    ? 'dark-header'
    : '';

?>

<header id="main-header" class="<?= $headerClass; ?>">
    <div style="display:flex; align-items:center; gap:10px;">
        <div class="burger-menu" id="burger-menu" onclick="toggleMenu()">
            <div class="bar"></div>
            <div class="bar"></div>
            <div class="bar"></div>
        </div>
    <div class="logo">
        <a href="<?= htmlspecialchars(route_url($lang ?? 'es'), ENT_QUOTES, 'UTF-8') ?>"><?php include dirname(__DIR__, 3) . '/public_html/assets/img/ikusa_inline.svg'; ?></a>
    </div>
    </div>

    <button type="button" class="header-talk" id="header-talk" aria-haspopup="dialog" aria-controls="appointment-dialog">Hablemos</button>

    <div class="menu" id="menu">
        <a href="<?= htmlspecialchars(route_url($lang ?? 'es'), ENT_QUOTES, 'UTF-8') ?>">Home</a>

        <a href="#" onclick="toggleServices()">Qué hacemos?</a>
        <div id="services-menu" class="dropdown">
            <a href="<?= htmlspecialchars(route_url('es/diseno-grafico'), ENT_QUOTES, 'UTF-8') ?>">Diseño Gráfico</a>
            <a href="<?= htmlspecialchars(route_url('es/desarrollo-web'), ENT_QUOTES, 'UTF-8') ?>">Diseño y Desarrollo Web</a>
            <a href="<?= htmlspecialchars(route_url('es/marketing-digital'), ENT_QUOTES, 'UTF-8') ?>">Marketing Digital</a>
        </div>

        <a href="#" onclick="togglePortfolio()">Portafolio</a>
        <div id="portfolio-menu" class="dropdown">
            <a href="<?= htmlspecialchars(route_url('es/logos'), ENT_QUOTES, 'UTF-8') ?>">Logos</a>
            <a href="<?= htmlspecialchars(route_url('es/tarjetas-de-visitas'), ENT_QUOTES, 'UTF-8') ?>">Cards</a>
            <a href="<?= htmlspecialchars(route_url('es/merchandising'), ENT_QUOTES, 'UTF-8') ?>">Merchandising</a>
        </div>
        
        <a href="<?= htmlspecialchars(route_url('es/proyectos'), ENT_QUOTES, 'UTF-8') ?>">Proyectos</a>
        
        <a href="<?= htmlspecialchars(route_url('es/nosotros'), ENT_QUOTES, 'UTF-8') ?>">Quiénes somos?</a>

    </div>

    <!--<div class="contact-us">-->
    <!--    <a href="<?= htmlspecialchars(route_url('es/contacto'), ENT_QUOTES, 'UTF-8') ?>">Contáctanos</a>-->
    <!--</div>-->
</header>

<dialog id="appointment-dialog" aria-label="Solicitar una reunión con Ikusa">
    <button type="button" class="appointment-dialog-close" aria-label="Cerrar formulario">&times;</button>
    <iframe title="Formulario de cita" data-src="<?= htmlspecialchars($assetPrefix . '/appointment.php?v=' . max(filemtime(dirname(__DIR__, 2) . '/src/Domains/Appointments/Views/Show.php'), filemtime(dirname(__DIR__, 2) . '/src/Domains/Appointments/LeadAppointmentController.php')), ENT_QUOTES, 'UTF-8') ?>"></iframe>
</dialog>

<!-- CHATBOT -->
<div id="chatbot-widget">
    <div id="chatbot-toggle">
        <img src="<?= htmlspecialchars(asset_url('img/chat-bot.svg'), ENT_QUOTES, 'UTF-8') ?>" alt="Chat Bot">
    </div>
    <div id="chatbot-box">
        <div class="chat-header">Soporte</div>
        <div class="chat-body" id="chat-messages"></div>
        <div class="chat-footer">
            <input type="text" id="chat-input" placeholder="Escribe..." />
            <button id="chat-send">Enviar</button>
        </div>
    </div>
</div>

<style>
.header-talk { padding: 11px 22px; border: 1px solid var(--brand-color, #e74722); border-radius: 0; background: var(--brand-color, #e74722); color: #fff; font: inherit; font-size: 14px; font-weight: 600; cursor: pointer; flex-shrink: 0; }
.header-talk:hover { filter: brightness(.9); }
#appointment-dialog { position: fixed; inset: 0; margin: auto; box-sizing: border-box; width: min(560px, calc(100vw - 32px)); height: fit-content; max-width: calc(100vw - 32px); max-height: calc(100dvh - 32px); padding: 40px 0 0; border: 0; border-radius: 10px; background: #fff; overflow: hidden; box-shadow: 0 20px 70px rgba(0,0,0,.25); }
#appointment-dialog::backdrop { background: rgba(0,0,0,.65); }
#appointment-dialog iframe { display: block; width: 100%; height: min(690px, calc(100dvh - 72px)); border: 0; }
.appointment-dialog-close { position: absolute; right: 12px; top: 6px; border: 0; background: transparent; color: #222; font-size: 30px; cursor: pointer; }
body:has(#appointment-dialog[open]) { overflow: hidden; }
@media (max-width: 480px) { .header-talk { padding: 10px 14px; } }
header {
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    z-index: 9999;

    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 15px;

    padding: 15px 20px;
    box-sizing: border-box;
    transition: background 0.3s ease;
}

header.scrolled {
    background: #fff;
    box-shadow: 0 2px 10px rgba(0,0,0,0.1);
}

.logo {
    display: flex;
    align-items: center;
}

.logo img {
    height: 40px;
    width: auto;
    display: block;
    transition: filter 0.3s ease;
}

.logo svg{
    height:40px;
    width:auto;
    display:block;
    color:#fff;
    transition:color .3s ease;
}

/* Home (antes del scroll) */
header:not(.scrolled):not(.dark-header) .logo svg{
    color:#fff;
}

/* Páginas claras */
header.dark-header .logo svg{
    color:#000;
}

/* Siempre negro al hacer scroll */
header.scrolled .logo svg{
    color:#000;
}




/* ── BURGER ── */
.burger-menu {
    display: flex;
    flex-direction: column;
    gap: 5px;
    cursor: pointer;
    padding: 10px;
    z-index: 1000;
}

.bar {
    width: 25px;
    height: 3px;
    background: var(--brand-color);
    border-radius: 3px;
    transition: all 0.3s ease;
}


.burger-menu.active .bar:nth-child(1) {
    transform: translateY(8px) rotate(45deg);
}
.burger-menu.active .bar:nth-child(2) {
    opacity: 0;
}
.burger-menu.active .bar:nth-child(3) {
    transform: translateY(-8px) rotate(-45deg);
}

/* ── MENÚ ── */
.menu {
    display: none;
    flex-direction: column;
    position: absolute;
    top: 70px;
    left: 0;
    width: 100%;
    background: #fff;
    box-shadow: 0 4px 12px rgba(0,0,0,0.1);
    z-index: 1000;
}

.menu.active {
    display: flex;
}

.menu a {
    padding: 14px 20px;
    text-decoration: none;
    color: #000;
    font-size: 15px;
    border-bottom: 1px solid #eee;
}

.menu a:hover {
    background: #f5f5f5;
}

/* ── DROPDOWNS ── */
.dropdown {
    display: none;
    flex-direction: column;
    background: #f9f9f9;
}

.dropdown.open {
    display: flex;
}

.dropdown a {
    padding: 12px 36px;
    font-size: 14px;
    color: #444;
    border-bottom: 1px solid #eee;
}

.dropdown a:hover {
    background: #efefef;
}

/* ── CONTACT US ── */
.contact-us {
    position: fixed;
    right: -30px;
    top: 50%;
    transform: translateY(-50%) rotate(-90deg);
    width: 120px;
    height: 40px;
    display: flex;
    justify-content: center;
    align-items: center;
    background: var(--color-primary);
    z-index: 200;
}

.contact-us a {
    text-decoration: none;
    color: white;
    font-size: 14px;
    white-space: nowrap;
}

/* ── CHATBOT ── */
#chatbot-widget {
    position: fixed;
    bottom: calc(36px + env(safe-area-inset-bottom, 0px));
    right: 20px;
    z-index: 999;
}

#accessibility-toggle.accessibility-toggle {
    position: fixed;
    left: auto;
    right: 87px;
    bottom: calc(36px + env(safe-area-inset-bottom, 0px));
    width: 55px;
    height: 55px;
    box-sizing: border-box;
    background-color: #f15a24;
    color: #171717;
}

#chatbot-toggle {
    width: 55px;
    height: 55px;
    cursor: pointer;
}

#chatbot-toggle img {
    width: 100%;
    height: 100%;
    object-fit: contain;
}

#chatbot-box {
    display: none;
    flex-direction: column;
    width: 300px;
    height: 400px;
    background: #fff;
    border-radius: 10px;
    box-shadow: 0 5px 20px rgba(0,0,0,0.2);
    overflow: hidden;
    position: absolute;
    bottom: 65px;
    right: 0;
}

#chatbot-box.open {
    display: flex;
}

.chat-header {
    background: #000;
    color: #fff;
    padding: 10px 14px;
    font-size: 14px;
    font-weight: 600;
}

.chat-body {
    flex: 1;
    padding: 10px;
    overflow-y: auto;
    font-size: 13px;
    display: flex;
    flex-direction: column;
    gap: 6px;
}

.chat-body .user {
    align-self: flex-end;
    background: #000;
    color: #fff;
    padding: 6px 10px;
    border-radius: 10px 10px 0 10px;
    max-width: 80%;
}

.chat-body .bot {
    align-self: flex-start;
    background: #f0f0f0;
    color: #000;
    padding: 6px 10px;
    border-radius: 10px 10px 10px 0;
    max-width: 80%;
}

.chat-footer {
    display: flex;
    border-top: 1px solid #ddd;
}

.chat-footer input {
    flex: 1;
    border: none;
    padding: 10px;
    outline: none;
    font-size: 13px;
}

.chat-footer button {
    border: none;
    background: #000;
    color: #fff;
    padding: 10px 14px;
    cursor: pointer;
    font-size: 13px;
}

.chat-footer button:hover {
    background: #333;
}
</style>

<script>
(() => {
    const dialog = document.getElementById('appointment-dialog');
    document.getElementById('header-talk').addEventListener('click', () => {
        const frame = dialog.querySelector('iframe');
        const formUrl = new URL(frame.dataset.src, window.location.href);
        formUrl.searchParams.set('opened', Date.now().toString());
        frame.src = formUrl.href;
        dialog.showModal();
    });
    dialog.querySelector('.appointment-dialog-close').addEventListener('click', () => dialog.close());
    dialog.addEventListener('click', event => {
        if (event.target !== dialog) return;
        const rect = dialog.getBoundingClientRect();
        if (event.clientX < rect.left || event.clientX > rect.right || event.clientY < rect.top || event.clientY > rect.bottom) dialog.close();
    });
})();
/* ── SCROLL: cambio de color header + logo ── */
window.addEventListener('scroll', function() {
    var header = document.getElementById('main-header');
    if (window.scrollY > 80) {
        header.classList.add('scrolled');
    } else {
        header.classList.remove('scrolled');
    }
});

/* ── BURGER ── */
function toggleMenu() {
    document.getElementById('burger-menu').classList.toggle('active');
    document.getElementById('menu').classList.toggle('active');

    if (!document.getElementById('menu').classList.contains('active')) {
        document.getElementById('services-menu').style.display = 'none';
        document.getElementById('portfolio-menu').style.display = 'none';
    }
}

/* ── DROPDOWNS ── */
function toggleServices() {
    var menu = document.getElementById('services-menu');
    if (menu.style.display === 'flex') {
        menu.style.display = 'none';
    } else {
        document.getElementById('portfolio-menu').style.display = 'none';
        menu.style.display = 'flex';
    }
}

function togglePortfolio() {
    var menu = document.getElementById('portfolio-menu');
    if (menu.style.display === 'flex') {
        menu.style.display = 'none';
    } else {
        document.getElementById('services-menu').style.display = 'none';
        menu.style.display = 'flex';
    }
}

/* ── CHATBOT ── */
document.addEventListener('DOMContentLoaded', function() {
    var toggleBtn = document.getElementById('chatbot-toggle');
    var chatBox   = document.getElementById('chatbot-box');
    var sendBtn   = document.getElementById('chat-send');
    var input     = document.getElementById('chat-input');
    var messages  = document.getElementById('chat-messages');

    toggleBtn.addEventListener('click', function() {
        chatBox.classList.toggle('open');
    });

    sendBtn.addEventListener('click', sendMessage);

    input.addEventListener('keydown', function(e) {
        if (e.key === 'Enter') sendMessage();
    });

    function sendMessage() {
        var text = input.value.trim();
        if (!text) return;

        addMessage('user', text);
        input.value = '';

        fetch(<?= json_encode(route_url('index.php?page=chat&action=send')) ?>, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json; charset=UTF-8' },
            body: JSON.stringify({ message: text })
        })
        .then(function(res) { return res.json().catch(function() {
                return {error: 'invalid_json'};
            }); })
        .then(function(data) {
            addMessage('bot', data.response || (data.error === 'invalid_json' ? 'Respuesta del servidor no válida.' : 'Chat temporalmente no disponible.'));
        })
        .catch(function() {
            addMessage('bot', 'Error de conexión');
        });
    }

    function addMessage(type, text) {
        var div = document.createElement('div');
        div.className = type;
        div.innerText = text;
        messages.appendChild(div);
        messages.scrollTop = messages.scrollHeight;
    }
});
</script>
