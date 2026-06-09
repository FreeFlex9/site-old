// Registro do Service Worker
if ('serviceWorker' in navigator) {
    window.addEventListener('load', () => {
        navigator.serviceWorker.register('sw.js')
            .then(reg => console.log('Service Worker registrado.', reg))
            .catch(err => console.log('Erro ao registrar Service Worker:', err));
    });
}

// Lógica do Popup de Instalação
let deferredPrompt;
const isIos = /iphone|ipad|ipod/.test(window.navigator.userAgent.toLowerCase());
const isInStandaloneMode = ('standalone' in window.navigator) && (window.navigator.standalone);

// Cria o HTML do Popup dinamicamente
function createPwaPopup() {
    // Se já estiver instalado ou em modo standalone, não mostra
    if (window.matchMedia('(display-mode: standalone)').matches || isInStandaloneMode) {
        return;
    }

    // Verifica se já fechou o popup recentemente (cookie/localStorage)
    if (localStorage.getItem('pwa_popup_closed')) {
        // Opcional: definir um tempo de expiração para mostrar novamente
        return; 
    }

    const popupHTML = `
    <div id="pwa-install-popup" style="
        position: fixed; 
        bottom: 20px; 
        left: 50%; 
        transform: translateX(-50%); 
        width: 90%; 
        max-width: 400px; 
        background: #fff; 
        border-radius: 16px; 
        box-shadow: 0 10px 25px rgba(0,0,0,0.2); 
        padding: 20px; 
        z-index: 9999; 
        display: none; 
        flex-direction: column;
        align-items: center;
        text-align: center;
        font-family: sans-serif;
        border: 1px solid #e0e0e0;
    ">
        <button id="pwa-close-btn" style="
            position: absolute; 
            top: 10px; 
            right: 15px; 
            background: none; 
            border: none; 
            font-size: 20px; 
            color: #999; 
            cursor: pointer;
        ">&times;</button>
        
        <div style="background-color: #ffffff; border-radius: 12px; padding: 5px; box-shadow: 0 2px 8px rgba(0,0,0,0.15); margin-bottom: 10px;">
            <img src="uploads/freeflex.png" alt="FreeFlex Logo" style="width: 60px; height: 60px; object-fit: contain; display: block;">
        </div>
        
        <h3 style="margin: 0 0 5px 0; color: #358c9c; font-size: 18px;">Instale o FreeFlex</h3>
        <p style="margin: 0 0 15px 0; color: #666; font-size: 14px;">Tenha acesso rápido e fácil direto da tela inicial do seu celular.</p>
        
        <div id="pwa-action-container" style="width: 100%;">
            <!-- Botão ou Instrução será injetado aqui -->
        </div>
    </div>
    `;

    document.body.insertAdjacentHTML('beforeend', popupHTML);

    const popup = document.getElementById('pwa-install-popup');
    const closeBtn = document.getElementById('pwa-close-btn');
    const actionContainer = document.getElementById('pwa-action-container');

    // Fechar Popup
    closeBtn.addEventListener('click', () => {
        popup.style.display = 'none';
        localStorage.setItem('pwa_popup_closed', 'true'); // Lembrar que fechou
    });

    // Android / Chrome PC
    window.addEventListener('beforeinstallprompt', (e) => {
        e.preventDefault();
        deferredPrompt = e;
        
        // Mostra o popup
        popup.style.display = 'flex';
        
        actionContainer.innerHTML = `
            <button id="pwa-install-btn" style="
                background: #358c9c; 
                color: white; 
                border: none; 
                padding: 12px 24px; 
                border-radius: 8px; 
                font-weight: bold; 
                font-size: 15px; 
                cursor: pointer; 
                width: 100%;
                box-shadow: 0 4px 6px rgba(53, 140, 156, 0.3);
            ">Instalar Agora</button>
        `;

        const installBtn = document.getElementById('pwa-install-btn');
        installBtn.addEventListener('click', () => {
            popup.style.display = 'none';
            deferredPrompt.prompt();
            deferredPrompt.userChoice.then((choiceResult) => {
                if (choiceResult.outcome === 'accepted') {
                    console.log('Usuário aceitou a instalação');
                } else {
                    console.log('Usuário recusou a instalação');
                }
                deferredPrompt = null;
            });
        });
    });

    // iOS (Instrução Manual)
    if (isIos && !isInStandaloneMode) {
        popup.style.display = 'flex';
        actionContainer.innerHTML = `
            <div style="background: #f8f9fa; padding: 10px; border-radius: 8px; text-align: left; font-size: 13px; color: #555;">
                <p style="margin: 0 0 5px 0;">Para instalar no iPhone/iPad:</p>
                <ol style="margin: 0; padding-left: 20px;">
                    <li style="margin-bottom: 5px;">Toque no botão <strong>Compartilhar</strong> <img src="https://img.icons8.com/ios-glyphs/30/000000/share-rounded.png" style="width: 14px; vertical-align: middle;"> abaixo.</li>
                    <li>Role e selecione <strong>Adicionar à Tela de Início</strong> <img src="https://img.icons8.com/ios-glyphs/30/000000/plus-math.png" style="width: 14px; vertical-align: middle;">.</li>
                </ol>
            </div>
        `;
    }
}

// Inicializa
createPwaPopup();