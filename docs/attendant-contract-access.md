# Acesso dos atendentes aos contratos

Correção de 17/12/2026. A verificação administrativa do addon exigia `perm_numClientes`, que controla o contador de clientes. Atendentes com `perm_clientes=sim` e `perm_numClientes=nao` eram bloqueados com HTTP 403, apesar de poderem consultar clientes no MK-AUTH.

O controle de contratos passa a exigir `perm_clientes=sim`. A sessão administrativa nativa, a existência do operador e as restrições `cli_grupos` continuam obrigatórias. Nenhuma permissão de usuário é alterada no banco.

O teste `scripts/test-admin-contract-scope.php` verifica a permissão consultada, o acesso de atendentes sem a permissão do contador, o limite de grupos e a rejeição de operador inexistente ou sessão ausente. A correção foi aplicada na Quality com backup do arquivo anterior; quatro contas antes bloqueadas passaram na verificação, e a API anônima continuou retornando 401.

Esta correção não inclui os ajustes visuais e filtros ainda em homologação na Quality.
