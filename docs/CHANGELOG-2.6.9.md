# Controle de Contratos 2.6.9 | pacote 1.6.7

A atualização mantém proprietário, grupo e permissões dos arquivos e diretórios existentes, inclusive do código substituído e da pasta `logs`. Arquivos novos recebem os padrões do pacote. Se a cópia de atributos falhar, o instalador restaura a versão anterior.

O instalador preserva o link nativo de `addons.class.php` para `/opt/mk-auth/include/addons.inc.hhvm`. Outros links simbólicos e arquivos especiais interrompem a atualização antes da troca. É necessário GNU cp com suporte a `--attributes-only`.

Para atualizar pela Suite, use a revisão que exclui Contratos da etapa final de ajuste de permissões. Versões antigas da Suite podem reaplicar permissões depois que o instalador de Contratos terminar.