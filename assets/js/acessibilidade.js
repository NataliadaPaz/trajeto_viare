/**
 * ARQUIVO: /destino_certo/assets/js/acessibilidade.js
 * Toolbar de acessibilidade WCAG 2.1 AA
 * Contraste (normal, alto, escuro), tamanho de fonte, espacamento
 * SEM filter invert() — usa classes CSS
 * Persistencia via localStorage
 */

(function() {
    'use strict';

    // Criar a barra de acessibilidade
    var toolbar = document.createElement('div');
    toolbar.id = 'acessibilidade-toolbar';
    toolbar.setAttribute('role', 'toolbar');
    toolbar.setAttribute('aria-label', 'Ferramentas de acessibilidade');
    toolbar.innerHTML = '' +
        '<button type="button" id="acc-toggle" aria-expanded="false" aria-controls="acc-panel" aria-label="Abrir ferramentas de acessibilidade" class="acc-toggle-btn">' +
            '\u2699\uFE0F Acessibilidade' +
        '</button>' +
        '<div id="acc-panel" class="acc-panel" role="region" aria-label="Painel de acessibilidade" hidden>' +
            '<fieldset>' +
                '<legend>Contraste</legend>' +
                '<button type="button" data-contraste="normal" aria-pressed="true" class="acc-btn">Normal</button>' +
                '<button type="button" data-contraste="alto" aria-pressed="false" class="acc-btn">Alto Contraste</button>' +
                '<button type="button" data-contraste="escuro" aria-pressed="false" class="acc-btn">Modo Escuro</button>' +
            '</fieldset>' +
            '<fieldset>' +
                '<legend>Tamanho da Fonte</legend>' +
                '<button type="button" data-fonte="diminuir" aria-label="Diminuir fonte" class="acc-btn">A\u2212</button>' +
                '<button type="button" data-fonte="normal" aria-label="Fonte normal" class="acc-btn">A</button>' +
                '<button type="button" data-fonte="aumentar" aria-label="Aumentar fonte" class="acc-btn">A+</button>' +
            '</fieldset>' +
            '<fieldset>' +
                '<legend>Espa\u00E7amento</legend>' +
                '<button type="button" data-espacamento="normal" aria-pressed="true" class="acc-btn">Normal</button>' +
                '<button type="button" data-espacamento="amplo" aria-pressed="false" class="acc-btn">Amplo</button>' +
            '</fieldset>' +
            '<button type="button" id="acc-reset" class="acc-btn acc-reset">Resetar Tudo</button>' +
        '</div>';

    // Inserir no final do body
    document.body.appendChild(toolbar);

    // Referencias
    var toggleBtn = document.getElementById('acc-toggle');
    var panel = document.getElementById('acc-panel');
    var html = document.documentElement;

    // Estado inicial (localStorage)
    var fontSize = parseInt(localStorage.getItem('acc-fontsize')) || 100;
    var contraste = localStorage.getItem('acc-contraste') || 'normal';
    var espacamento = localStorage.getItem('acc-espacamento') || 'normal';

    // Aplicar estado salvo ao carregar
    aplicarFontSize();
    aplicarContraste(contraste);
    aplicarEspacamento(espacamento);
    sincronizarBotoes();

    // Toggle do painel
    toggleBtn.addEventListener('click', function(e) {
        e.stopPropagation();
        var isHidden = panel.hidden;
        panel.hidden = !isHidden;
        toggleBtn.setAttribute('aria-expanded', isHidden ? 'true' : 'false');
        if (isHidden) {
            panel.querySelector('button').focus();
        }
    });

    // Fechar com Escape
    panel.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            fecharPainel();
        }
    });

    // Fechar ao clicar fora
    document.addEventListener('click', function(e) {
        if (!toolbar.contains(e.target) && !panel.hidden) {
            fecharPainel();
        }
    });

    function fecharPainel() {
        panel.hidden = true;
        toggleBtn.setAttribute('aria-expanded', 'false');
        toggleBtn.focus();
    }

    // Eventos dos botoes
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

        // Espacamento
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

    function sincronizarBotoes() {
        panel.querySelectorAll('[data-contraste]').forEach(function(b) {
            b.setAttribute('aria-pressed', b.dataset.contraste === contraste ? 'true' : 'false');
        });
        panel.querySelectorAll('[data-espacamento]').forEach(function(b) {
            b.setAttribute('aria-pressed', b.dataset.espacamento === espacamento ? 'true' : 'false');
        });
    }

    // ========================================================
    // MOBILE MENU TOGGLE
    // ========================================================
    var menuToggle = document.querySelector('.menu-toggle');
    var navElement = document.querySelector('.site-header nav');

    if (menuToggle && navElement) {
        menuToggle.addEventListener('click', function() {
            var isOpen = navElement.classList.toggle('nav-open');
            menuToggle.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
            menuToggle.setAttribute('aria-label', isOpen ? 'Fechar menu' : 'Abrir menu');
            menuToggle.innerHTML = isOpen ? '&#10005;' : '&#9776;';
        });

        // Dropdown toggle em mobile
        var dropdowns = document.querySelectorAll('.nav-dropdown > a');
        dropdowns.forEach(function(link) {
            link.addEventListener('click', function(e) {
                if (window.innerWidth < 768) {
                    e.preventDefault();
                    link.parentElement.classList.toggle('open');
                }
            });
        });
    }

})();
