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
document.querySelectorAll('.alerta-sucesso:not(.fixo)').forEach(a => {
    setTimeout(() => { a.style.transition = 'opacity .5s'; a.style.opacity = '0'; }, 4000);
    setTimeout(() => a.remove(), 4600);
});

// Pedir confirmação antes de ações importantes (apagar, cancelar...)
document.querySelectorAll('form[data-confirmar]').forEach(form => {
    form.addEventListener('submit', ev => {
        if (!confirm(form.dataset.confirmar)) ev.preventDefault();
    });
});

// Botão de imprimir a fatura
document.querySelectorAll('[data-imprimir]').forEach(btn => {
    btn.addEventListener('click', () => window.print());
});

// Checkout: mostrar os campos da nova morada só quando "Usar outra morada" está escolhido
const novaMorada = document.getElementById('novaMorada');
const radiosMorada = document.querySelectorAll('input[name="morada_id"]');
if (novaMorada && radiosMorada.length) {
    const atualizar = () => {
        const escolhida = document.querySelector('input[name="morada_id"]:checked');
        novaMorada.hidden = !escolhida || escolhida.value !== 'nova';
    };
    radiosMorada.forEach(r => r.addEventListener('change', atualizar));
    atualizar();
}

// FAQ: filtrar perguntas enquanto se escreve
const pesquisaFaq = document.getElementById('pesquisaFaq');
if (pesquisaFaq) {
    pesquisaFaq.addEventListener('input', () => {
        const termo = pesquisaFaq.value.trim().toLowerCase();
        let visiveis = 0;
        document.querySelectorAll('.faq-grupo').forEach(grupo => {
            let noGrupo = 0;
            grupo.querySelectorAll('.faq-item').forEach(item => {
                const mostra = !termo || item.textContent.toLowerCase().includes(termo);
                item.hidden = !mostra;
                item.open = !!termo && mostra;
                if (mostra) noGrupo++;
            });
            grupo.hidden = noGrupo === 0;
            visiveis += noGrupo;
        });
        document.getElementById('faqVazio').hidden = visiveis > 0;
    });
}

// Aviso de cookies: aparece até a pessoa clicar em "Compreendi"
// (o localStorage pode não estar disponível em alguns browsers, por isso o try/catch)
const avisoCookies = document.getElementById('avisoCookies');
if (avisoCookies) {
    let jaViu = false;
    try { jaViu = localStorage.getItem('aviso_cookies') === 'ok'; } catch (e) { }
    avisoCookies.hidden = jaViu;
    document.getElementById('aceitarCookies').addEventListener('click', () => {
        try { localStorage.setItem('aviso_cookies', 'ok'); } catch (e) { }
        avisoCookies.hidden = true;
    });
}
