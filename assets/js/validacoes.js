/**
 * ARQUIVO: /destino_certo/assets/js/validacoes.js
 * Validações client-side em vanilla JavaScript
 * Complementa as validações PHP (nunca substitui)
 */

// Toggle visibilidade da senha
function toggleSenha(btn, inputId) {
    var input = document.getElementById(inputId);
    if (!input) return;
    if (input.type === 'password') {
        input.type = 'text';
        btn.textContent = 'Ocultar';
        btn.setAttribute('aria-pressed', 'true');
        btn.setAttribute('aria-label', 'Ocultar senha');
    } else {
        input.type = 'password';
        btn.textContent = 'Mostrar';
        btn.setAttribute('aria-pressed', 'false');
        btn.setAttribute('aria-label', 'Mostrar senha');
    }
}

// Máscara de CPF
function mascaraCPF(input) {
    var valor = input.value.replace(/\D/g, '');
    if (valor.length > 11) valor = valor.substring(0, 11);
    if (valor.length > 9) {
        valor = valor.replace(/(\d{3})(\d{3})(\d{3})(\d{1,2})/, '$1.$2.$3-$4');
    } else if (valor.length > 6) {
        valor = valor.replace(/(\d{3})(\d{3})(\d{1,3})/, '$1.$2.$3');
    } else if (valor.length > 3) {
        valor = valor.replace(/(\d{3})(\d{1,3})/, '$1.$2');
    }
    input.value = valor;
}

// Máscara de telefone
function mascaraTelefone(input) {
    var valor = input.value.replace(/\D/g, '');
    if (valor.length > 11) valor = valor.substring(0, 11);
    if (valor.length > 10) {
        valor = valor.replace(/(\d{2})(\d{5})(\d{4})/, '($1) $2-$3');
    } else if (valor.length > 6) {
        valor = valor.replace(/(\d{2})(\d{4})(\d{0,4})/, '($1) $2-$3');
    } else if (valor.length > 2) {
        valor = valor.replace(/(\d{2})(\d{0,5})/, '($1) $2');
    }
    input.value = valor;
}

// Validar email
function validarEmail(email) {
    var re = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    return re.test(email);
}

// Mostrar erro em campo
function mostrarErro(inputId, mensagem) {
    var errorSpan = document.getElementById(inputId + '-erro');
    if (errorSpan) {
        errorSpan.textContent = mensagem;
        errorSpan.style.display = 'block';
    }
    var input = document.getElementById(inputId);
    if (input) {
        input.setAttribute('aria-invalid', 'true');
        input.classList.add('input-erro');
    }
}

// Limpar erro de campo
function limparErro(inputId) {
    var errorSpan = document.getElementById(inputId + '-erro');
    if (errorSpan) {
        errorSpan.textContent = '';
        errorSpan.style.display = 'none';
    }
    var input = document.getElementById(inputId);
    if (input) {
        input.removeAttribute('aria-invalid');
        input.classList.remove('input-erro');
    }
}

// Inicializar máscaras e validações ao carregar
document.addEventListener('DOMContentLoaded', function() {
    // Aplicar máscara de CPF
    var cpfInput = document.getElementById('cpf');
    if (cpfInput) {
        cpfInput.addEventListener('input', function() {
            mascaraCPF(this);
        });
    }

    // Aplicar máscara de telefone
    var telInput = document.getElementById('telefone');
    if (telInput) {
        telInput.addEventListener('input', function() {
            mascaraTelefone(this);
        });
    }

    // Validação em tempo real do email
    var emailInput = document.getElementById('email');
    if (emailInput) {
        emailInput.addEventListener('blur', function() {
            if (this.value && !validarEmail(this.value)) {
                mostrarErro('email', 'Formato de e-mail inválido.');
            } else {
                limparErro('email');
            }
        });
    }

    // Validação de senha (mínimo 8 caracteres)
    var senhaInput = document.getElementById('senha');
    if (senhaInput) {
        senhaInput.addEventListener('blur', function() {
            if (this.value && this.value.length < 8) {
                mostrarErro('senha', 'A senha deve ter no mínimo 8 caracteres.');
            } else {
                limparErro('senha');
            }
        });
    }

    // Validação de confirmação de senha
    var senhaConfirma = document.getElementById('senha_confirma');
    if (senhaConfirma && senhaInput) {
        senhaConfirma.addEventListener('blur', function() {
            if (this.value && this.value !== senhaInput.value) {
                mostrarErro('senha_confirma', 'As senhas não coincidem.');
            } else {
                limparErro('senha_confirma');
            }
        });
    }

    // Validação de nome
    var nomeInput = document.getElementById('nome');
    if (nomeInput) {
        nomeInput.addEventListener('blur', function() {
            if (this.hasAttribute('required') && !this.value.trim()) {
                mostrarErro('nome', 'O nome é obrigatório.');
            } else {
                limparErro('nome');
            }
        });
    }

    // Validação no submit de formulários
    var forms = document.querySelectorAll('form.form-auth, form.form-cadastro');
    forms.forEach(function(form) {
        form.addEventListener('submit', function(e) {
            var isValid = true;

            // Verificar campos obrigatórios
            var requiredFields = form.querySelectorAll('[required]');
            requiredFields.forEach(function(field) {
                if (!field.value.trim()) {
                    e.preventDefault();
                    isValid = false;
                    var fieldId = field.id || field.name;
                    mostrarErro(fieldId, 'Este campo é obrigatório.');
                }
            });

            // Verificar email
            var emailField = form.querySelector('#email');
            if (emailField && emailField.value && !validarEmail(emailField.value)) {
                e.preventDefault();
                isValid = false;
                mostrarErro('email', 'Formato de e-mail inválido.');
            }

            // Verificar senha
            var senhaField = form.querySelector('#senha');
            if (senhaField && senhaField.value && senhaField.value.length < 8) {
                e.preventDefault();
                isValid = false;
                mostrarErro('senha', 'A senha deve ter no mínimo 8 caracteres.');
            }

            // Verificar confirmação de senha
            var confirmaField = form.querySelector('#senha_confirma');
            if (confirmaField && senhaField && confirmaField.value !== senhaField.value) {
                e.preventDefault();
                isValid = false;
                mostrarErro('senha_confirma', 'As senhas não coincidem.');
            }

            if (!isValid) {
                // Focar no primeiro campo com erro
                var firstError = form.querySelector('.input-erro');
                if (firstError) firstError.focus();
            }
        });
    });
});
