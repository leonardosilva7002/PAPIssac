// Âmbar Perfumaria — interações da loja

// Menu no telemóvel
const menuBtn = document.getElementById('menuBtn');
const menu = document.getElementById('menu');
if (menuBtn && menu) {
    menuBtn.addEventListener('click', () => menu.classList.toggle('aberto'));
}

// Galeria da página de produto: clicar na miniatura troca a imagem principal
const imgPrincipal = document.getElementById('imgPrincipal');
document.querySelectorAll('.miniatura').forEach(btn => {
    btn.addEventListener('click', () => {
        imgPrincipal.src = btn.dataset.src;
        document.querySelectorAll('.miniatura').forEach(b => b.classList.remove('ativa'));
        btn.classList.add('ativa');
    });
});

// Botões + / − da quantidade
document.querySelectorAll('.qtd-btn').forEach(btn => {
    btn.addEventListener('click', () => {
        const input = btn.parentElement.querySelector('input');
        const min = parseInt(input.min) || 1;
        const max = parseInt(input.max) || 99;
        let valor = (parseInt(input.value) || 1) + parseInt(btn.dataset.delta);
        input.value = Math.min(max, Math.max(min, valor));
    });
});

// Esconder alertas de sucesso passado uns segundos
document.querySelectorAll('.alerta-sucesso').forEach(a => {
    setTimeout(() => { a.style.transition = 'opacity .5s'; a.style.opacity = '0'; }, 4000);
    setTimeout(() => a.remove(), 4600);
});
