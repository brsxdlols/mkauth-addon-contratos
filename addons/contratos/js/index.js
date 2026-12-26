function confirmDelete(filePath) {
    if (confirm('Deseja realmente excluir este contrato?')) {
        window.location.href = 'excluir_arquivo.php?file=' + encodeURIComponent(filePath);
    }
}

function escapeHtml(value) {
    const div = document.createElement('div');
    div.textContent = value == null ? '' : String(value);
    return div.innerHTML;
}

function escapeAttribute(value) {
    return escapeHtml(value).replace(/`/g, '&#96;');
}

function abrirRenovacao(uuid, login, nome) {
    const params = new URLSearchParams({uuid: uuid, login: login, nome: nome});
    const modal = document.getElementById('renewalModal');
    const frame = document.getElementById('renewalModalFrame');
    if (!modal || !frame) return;

    frame.src = 'renovacao.php?' + params.toString();
    modal.classList.add('active');
    modal.setAttribute('aria-hidden', 'false');
    document.body.classList.add('renewal-modal-open');
    const close = modal.querySelector('.renewal-modal-close');
    if (close) close.focus();
}

function fecharRenovacao(recarregar) {
    const modal = document.getElementById('renewalModal');
    const frame = document.getElementById('renewalModalFrame');
    if (!modal) return;

    modal.classList.remove('active');
    modal.setAttribute('aria-hidden', 'true');
    document.body.classList.remove('renewal-modal-open');
    if (frame) window.setTimeout(function () { frame.src = 'about:blank'; }, 180);
    if (recarregar) window.location.reload();
}

window.addEventListener('message', function (event) {
    if (event.origin !== window.location.origin || !event.data) return;
    if (event.data.type === 'contratos-renovacao-close') fecharRenovacao(false);
    if (event.data.type === 'contratos-renovacao-refresh') fecharRenovacao(true);
});

document.addEventListener('keydown', function (event) {
    const modal = document.getElementById('renewalModal');
    if (event.key === 'Escape' && modal && modal.classList.contains('active')) fecharRenovacao(false);
});

function renderizarTabela(contratos) {
    const tbody = document.querySelector('#clientTable tbody');
    if (!tbody) return;
    if (!contratos.length) {
        tbody.innerHTML = '<tr><td colspan="16" class="empty-contracts">Nenhum contrato encontrado neste filtro.</td></tr>';
        return;
    }

    tbody.innerHTML = contratos.map((item) => {
        const pdfURL = item.caminho_arquivo || '#';
        const uuid = escapeAttribute(item.uuid_cliente);
        const login = escapeAttribute(item.login);
        const nome = escapeAttribute(item.nome_cliente);
        return `<tr data-status="${escapeAttribute(item.status_key)}">
            <td data-label="Cliente" style="text-align:left">${escapeHtml(item.nome_cliente)}</td>
            <td data-label="Situação"><span class="status-dot" style="background-color:${escapeAttribute(item.status_color)}"></span><span class="status-text">${escapeHtml(item.status_label)}</span></td>
            <td data-label="Início">${escapeHtml(item.data_criacao_formatada)}</td>
            <td data-label="Vencimento">${escapeHtml(item.data_expiracao_formatada)}</td>
            <td data-label="Tempo restante">${escapeHtml(item.tempo_restante)}</td>
            <td data-label="Contrato e liberações">${!item.caminho_arquivo ? '<a class="attach-btn" href="anexar_contrato.php?uuid=' + encodeURIComponent(item.uuid_cliente) + '">Anexar contrato</a><br><a class="attach-btn" href="liberar_selfie.php?uuid=' + encodeURIComponent(item.uuid_cliente) + '">Liberação da selfie</a><br><a class="attach-btn" href="liberar_contato.php?uuid=' + encodeURIComponent(item.uuid_cliente) + '">Liberar sem validar contato</a>' : '<a href="' + escapeAttribute(pdfURL) + '" target="_blank" rel="noopener">Abrir contrato</a>' + (item.anexado ? '<small class="attachment-label">Anexado</small>' : '')}${item.history_url ? '<br><a href="' + escapeAttribute(item.history_url) + '">Histórico anterior</a>' : ''}</td>
            <td data-label="Renovar">${item.caminho_arquivo && !item.anexado && item.status_key !== 'pending' ? '<button type="button" class="renew-btn" data-uuid="' + uuid + '" data-login="' + login + '" data-nome="' + nome + '">Renovar</button>' : '--'}</td>
            <td data-label="Excluir">${item.caminho_arquivo && !item.anexado ? '<i class="bi-trash3-fill" style="color:#ff3860;cursor:pointer" data-delete-path="/opt/mk-auth' + escapeAttribute(pdfURL.split('?')[0]) + '" title="Excluir o contrato atual"></i>' : '--'}</td>
        </tr>`;
    }).join('');
}

document.addEventListener('click', function (event) {
    const closeRenewal = event.target.closest('[data-renewal-close]');
    if (closeRenewal) {
        fecharRenovacao(false);
        return;
    }
    const renew = event.target.closest('.renew-btn');
    if (renew && renew.dataset.uuid) {
        abrirRenovacao(renew.dataset.uuid, renew.dataset.login || '', renew.dataset.nome || '');
        return;
    }
    const remove = event.target.closest('[data-delete-path]');
    if (remove) confirmDelete(remove.dataset.deletePath);
});

function atualizarCardAtivo(status) {
    document.querySelectorAll('.contract-card').forEach((card) => {
        card.classList.toggle('active', card.dataset.status === status);
    });
}

function filtrarPorCard(status, card) {
    const select = document.getElementById('filterSelect');
    if (select) select.value = status;
    atualizarCardAtivo(status);
    filterTable(false);
    if (card) card.blur();
}

let contractSearchTimer = null;
let contractRequestRunning = false;
let contractQueuedPage = null;
let contractRevision = 0;
function agendarBuscaContratos() {
    window.clearTimeout(contractSearchTimer);
    contractSearchTimer = window.setTimeout(() => filterTable(), 350);
}
function contractParams(page) {
    const params = new URLSearchParams(window.location.search);
    const search = document.getElementById('searchInput').value.trim();
    params.set('busca', search);
    if (search !== '') params.delete('client');
    params.set('filtro', document.getElementById('filterSelect').value);
    params.set('por_pagina', document.getElementById('pageSize').value);
    for (const [id, name] of [['expiryFrom','vencimento_de'],['expiryUntil','vencimento_ate']]) {
        const value = document.getElementById(id)?.value || '';
        if (value) params.set(name, value); else params.delete(name);
    }
    params.set('pagina', String(page));
    return params;
}
function contractPagination(data) {
    const container = document.querySelector('.pagination-container');
    if (!container) return;
    const start = data.total ? (data.page - 1) * data.per_page + 1 : 0;
    const end = Math.min(data.page * data.per_page, data.total);
    const link = (page, label) => '<a class="pagination-btn" href="?' + escapeAttribute(contractParams(page).toString()) + '" data-contract-page="' + page + '">' + label + '</a>';
    container.innerHTML = '<div class="pagination-info">Mostrando ' + start + ' até ' + end + ' de ' + data.total + ' registros</div><div class="pagination-controls">' + (data.page > 1 ? link(1, 'Primeira') + link(data.page - 1, 'Anterior') : '') + '<span class="pagination-btn active">' + data.page + ' / ' + data.pages + '</span>' + (data.page < data.pages ? link(data.page + 1, 'Próxima') + link(data.pages, 'Última') : '') + '</div>';
}
function limparPeriodoContratos() {
    document.getElementById('expiryFrom').value = '';
    document.getElementById('expiryUntil').value = '';
    filterTable();
}
function filterTable(reset, page) {
    const from = document.getElementById('expiryFrom');
    const until = document.getElementById('expiryUntil');
    if (until) {
        until.setCustomValidity(from?.value && until.value && from.value > until.value ? 'A data final deve ser igual ou posterior à inicial.' : '');
        if (!until.reportValidity()) return;
    }
    contractQueuedPage = page || 1;
    contractRevision++;
    consultarPaginaContratos();
}
async function consultarPaginaContratos() {
    if (contractRequestRunning || contractQueuedPage === null) return;
    const page = contractQueuedPage;
    contractQueuedPage = null;
    const revision = contractRevision;
    const params = contractParams(page);
    contractRequestRunning = true;
    const table = document.getElementById('clientTable');
    if (table) table.setAttribute('aria-busy', 'true');
    try {
        const response = await fetch('ajax_buscar.php?' + params.toString(), {credentials:'same-origin', headers:{Accept:'application/json'}});
        const data = await response.json();
        if (!response.ok || !Array.isArray(data.rows)) throw new Error(data.error || 'Falha na consulta');
        if (revision !== contractRevision) return;
        renderizarTabela(data.rows);
        contractPagination(data);
        atualizarCardAtivo(data.status);
        window.history.replaceState(null, '', '?' + params.toString());
        window.contractPage = data;
    } catch (error) {
        if (revision === contractRevision) {
            let message = document.getElementById('contractSearchError');
            if (!message) { message = document.createElement('p'); message.id = 'contractSearchError'; message.setAttribute('role','alert'); table.parentNode.insertBefore(message, table); }
            message.textContent = 'Não foi possível consultar os contratos. Recarregue a página ou tente novamente.';
        }
    } finally {
        contractRequestRunning = false;
        if (table) table.removeAttribute('aria-busy');
        if (contractQueuedPage !== null) consultarPaginaContratos();
    }
}
document.addEventListener('click', function (event) {
    const page = event.target.closest('[data-contract-page]');
    if (page) { event.preventDefault(); filterTable(false, Number(page.dataset.contractPage)); }
});
document.addEventListener('DOMContentLoaded', function () {
    const data = window.contractPage;
    if (!data) return;
    document.getElementById('filterSelect').value = data.status;
    document.getElementById('pageSize').value = String(data.per_page);
    if (document.getElementById('expiryFrom')) document.getElementById('expiryFrom').value = data.date_from || '';
    if (document.getElementById('expiryUntil')) document.getElementById('expiryUntil').value = data.date_to || '';
    atualizarCardAtivo(data.status);
    contractPagination(data);
});

function fazerBackupContratos() {
    window.location.href = 'backup_contratos.php';
}

function selecionarAssinaturaProvedor() {
    const modal = document.getElementById('providerSignatureModal');
    if (modal && typeof modal.showModal === 'function') { modal.showModal(); return; }
    alterarAssinaturaProvedor();
}

function alterarAssinaturaProvedor() {
    const input = document.getElementById('signatureFileInput');
    if (input) input.click();
}

function enviarAssinaturaProvedor(input) {
    if (!input || !input.files || !input.files.length) return;
    const file = input.files[0];
    const allowedTypes = ['image/png', 'image/jpeg', 'image/webp', 'image/gif'];
    if (!allowedTypes.includes(file.type)) {
        alert('Formato não permitido. Use PNG, JPG, WEBP ou GIF.'); input.value = ''; return;
    }
    if (file.size <= 0 || file.size > 5 * 1024 * 1024) {
        alert('A imagem deve ter no máximo 5 MB.'); input.value = ''; return;
    }
    if (!confirm(`Usar "${file.name}" como assinatura do provedor? A imagem será convertida para fundo branco e traços pretos.`)) {
        input.value = ''; return;
    }
    const form = document.getElementById('signatureUploadForm');
    const button = document.getElementById('signatureUploadButton');
    if (!form || !button) return;
    button.classList.add('loading'); button.disabled = true;
    const label = button.querySelector('span:last-child');
    if (label) label.textContent = 'Enviando...';
    form.submit();
}
