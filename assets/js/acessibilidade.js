/**
 * ARQUIVO: /destino_certo/assets/js/acessibilidade.js
 * Toolbar de acessibilidade WCAG 2.1 AA
 * Contraste, tamanho de fonte, espaçamento de texto
 */

(function() {
    'use strict';

    // Criar a barra de acessibilidade
    var toolbar = document.createElement('div');
    toolbar.id = 'acessibilidade-toolbar';
    toolbar.setAttribute('role', 'toolbar');
    toolbar.setAttribute('aria-label', 'Ferramentas de acessibilidade');
    toolbar.innerHTML = '' +
        '<button type="button" id="acc-toggle" aria-expanded="false" aria-controls="acc-panel" aria-label="Abrir ferramentas de acessibilidade" class="acc-toggle-btn">&#9881; Acessibilidade</button>' +
        '<div id="acc-panel" class="acc-panel" role="region" aria-label="Painel de acessibilidade" hidden>' +
            '<fieldset>' +
                '<legend>Contraste</legend>' +
                '<button type="button" data-contraste="normal" aria-pressed="true" class="acc-btn">Normal</button>' +
                '<button type="button" data-contraste="alto" aria-pressed="false" class="acc-btn">Alto Contraste</button>' +
                '<button type="button" data-contraste="escuro" aria-pressed="false" class="acc-btn">Modo Escuro</button>' +
            '</fieldset>' +
            '<fieldset>' +
                '<legend>Tamanho da Fonte</legend>' +
                '<button type="button" data-fonte="diminuir" aria-label="Diminuir fonte" class="acc-btn">A-</button>' +
                '<button type="button" data-fonte="normal" aria-label="Fonte normal" class="acc-btn">A</button>' +
                '<button type="button" data-fonte="aumentar" aria-label="Aumentar fonte" class="acc-btn">A+</button>' +
            '</fieldset>' +
            '<fieldset>' +
                '<legend>Espaçamento</legend>' +
                '<button type="button" data-espacamento="normal" aria-pressed="true" class="acc-btn">Normal</button>' +
                '<button type="button" data-espacamento="amplo" aria-pressed="false" class="acc-btn">Amplo</button>' +
            '</fieldset>' +
            '<button type="button" id="acc-reset" class="acc-btn acc-reset">Resetar Tudo</button>' +
        '</div>';

    // Inserir no body
    document.body.insertBefore(toolbar, document.body.firstChild);

    // Referências
    var toggleBtn = document.getElementById('acc-toggle');
    var panel = document.getElementById('acc-panel');
    var html = document.documentElement;

    // Estado inicial
    var fontSize = parseInt(localStorage.getItem('acc-fontsize')) || 100;
    var contraste = localStorage.getItem('acc-contraste') || 'normal';
    var espacamento = localStorage.getItem('acc-espacamento') || 'normal';

    // Aplicar estado salvo
    aplicarFontSize();
    aplicarContraste(contraste);
    aplicarEspacamento(espacamento);

    // Toggle do painel
    toggleBtn.addEventListener('click', function() {
        var isOpen = panel.hidden;
        panel.hidden = !isOpen;
        toggleBtn.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
    });

    // Fechar com Escape
    panel.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            panel.hidden = true;
            toggleBtn.setAttribute('aria-expanded', 'false');
            toggleBtn.focus();
        }
    });

    // Eventos dos botões
    panel.addEventListener('click', function(e) {
        var btn = e.target;
        if (!btn.matches('button')) return;

        // Contraste
        if (btn.dataset.contraste) {
            aplicarContraste(btn.dataset.contraste);
            atualizarAriaPressedGroup(btn, 'data-contraste');
        }

        // Fonte
        if (btn.dataset.fonte) {
            if (btn.dataset.fonte === 'aumentar' && fontSize < 150) {
                fontSize += 10;
            } else if (btn.dataset.fonte === 'diminuir' && fontSize > 70) {
                fontSize -= 10;
            } else if (btn.dataset.fonte === 'normal') {
                fontSize = 100;
            }
            aplicarFontSize();
        }

        // Espaçamento
        if (btn.dataset.espacamento) {
            aplicarEspacamento(btn.dataset.espacamento);
            atualizarAriaPressedGroup(btn, 'data-espacamento');
        }
    });

    // Reset
    document.getElementById('acc-reset').addEventListener('click', function() {
        fontSize = 100;
        contraste = 'normal';
        espacamento = 'normal';
        aplicarFontSize();
        aplicarContraste('normal');
        aplicarEspacamento('normal');

        // Resetar aria-pressed
        panel.querySelectorAll('[data-contraste]').forEach(function(b) {
            b.setAttribute('aria-pressed', b.dataset.contraste === 'normal' ? 'true' : 'false');
        });
        panel.querySelectorAll('[data-espacamento]').forEach(function(b) {
            b.setAttribute('aria-pressed', b.dataset.espacamento === 'normal' ? 'true' : 'false');
        });

        localStorage.removeItem('acc-fontsize');
        localStorage.removeItem('acc-contraste');
        localStorage.removeItem('acc-espacamento');
    });

    function aplicarFontSize() {
        html.style.fontSize = fontSize + '%';
        localStorage.setItem('acc-fontsize', fontSize);
    }

    function aplicarContraste(modo) {
        html.classList.remove('contraste-alto', 'contraste-escuro');
        if (modo === 'alto') {
            html.classList.add('contraste-alto');
        } else if (modo === 'escuro') {
            html.classList.add('contraste-escuro');
        }
        contraste = modo;
        localStorage.setItem('acc-contraste', modo);
    }

    function aplicarEspacamento(modo) {
        html.classList.remove('espacamento-amplo');
        if (modo === 'amplo') {
            html.classList.add('espacamento-amplo');
        }
        espacamento = modo;
        localStorage.setItem('acc-espacamento', modo);
    }

    function atualizarAriaPressedGroup(activeBtn, dataAttr) {
        var group = panel.querySelectorAll('[' + dataAttr + ']');
        group.forEach(function(b) {
            b.setAttribute('aria-pressed', b === activeBtn ? 'true' : 'false');
        });
    }

})();
