// Âmbar — scripts do gestor

// Menu lateral no telemóvel
const menuBtn = document.getElementById('menuBtn');
const lateral = document.getElementById('lateral');
if (menuBtn && lateral) {
    menuBtn.addEventListener('click', () => lateral.classList.toggle('aberta'));
}

// Pedir confirmação antes de apagar
document.querySelectorAll('form.confirmar').forEach(form => {
    form.addEventListener('submit', ev => {
        if (!confirm(form.dataset.msg || 'Tens a certeza?')) ev.preventDefault();
    });
});

// Pré-visualizar a imagem principal antes de guardar
const inputPrincipal = document.getElementById('inputPrincipal');
const previewPrincipal = document.getElementById('previewPrincipal');
if (inputPrincipal && previewPrincipal) {
    inputPrincipal.addEventListener('change', () => {
        const f = inputPrincipal.files[0];
        if (f) previewPrincipal.src = URL.createObjectURL(f);
    });
}

// Pré-visualizar as fotografias da galeria escolhidas
const inputGaleria = document.getElementById('inputGaleria');
const previewGaleria = document.getElementById('previewGaleria');
if (inputGaleria && previewGaleria) {
    inputGaleria.addEventListener('change', () => {
        previewGaleria.innerHTML = '';
        [...inputGaleria.files].forEach(f => {
            const img = document.createElement('img');
            img.src = URL.createObjectURL(f);
            img.title = f.name + ' (nova)';
            previewGaleria.appendChild(img);
        });
    });
}

// Esconder alertas de sucesso
document.querySelectorAll('.alerta-sucesso').forEach(a => {
    setTimeout(() => { a.style.transition = 'opacity .5s'; a.style.opacity = '0'; }, 4000);
    setTimeout(() => a.remove(), 4600);
});
