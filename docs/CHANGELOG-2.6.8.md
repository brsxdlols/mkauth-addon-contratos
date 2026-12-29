# Controle de Contratos 2.6.8 · pacote 1.6.6

Versão estável homologada. Em Debian Buster e Devuan Beowulf x86_64 sem parser instalado, o instalador pode usar uma cópia local do pacote Debian 2.13.2-10 após conferir seu SHA-256. A extração é temporária. Sem parser ou pacote compatível, a correção de um perfil identificado falha e o instalador reverte a atualização.

## Instalação e atualização

O instalador oficial verifica a política do PHP Central nas instalações novas e nas atualizações em `/opt/mk-auth`. Usa Python 3, o parser local e as informações do kernel. Funciona sem systemd ou journalctl. A Suite já chama esse instalador.

A rotina procura uma única definição do PHP Central em modo de imposição (`enforce`) sob `/opt/mk-auth`. A versão do PHP e o nome do arquivo de perfil podem variar. Ela mantém as outras regras do provedor e inclui uma única vez `#include <local/mkauth-addon-contratos>`. A revisão 03 cobre os dois locks, o log de assinaturas e o vínculo específico para publicar o PDF sem sobrescrita. A geração e a validação de PDFs não mudaram.

- Sem AppArmor ou com o módulo inativo, a instalação segue sem mudar a política.
- Se não houver um perfil ativo identificável ou se a seleção for ambígua, o instalador avisa e segue sem informar que houve correção. Confira o aviso antes de liberar assinaturas.
- Não se alteram perfis com vários blocos, arquivos compartilhados ou links simbólicos. Para estruturas não reconhecidas, diretórios personalizados e regras adicionais de negação, revise a política local. As quatro regras se limitam ao caminho padrão.
- Em outra raiz de instalação, a rotina automática não toca na política do sistema hospedeiro.
- Antes de gravar, preserva os arquivos em `apparmor/` no backup privado da instalação. O código valida os nomes, a sintaxe e a expansão das regras sem carregar o perfil. Só recarrega o perfil afetado quando há mudança. Uma nova execução repõe a inclusão caso tenha sido retirada.
- Erros de validação, recarga e falhas posteriores no instalador acionam a restauração. Uma alteração concorrente ou uma falha ao restaurar a política anterior exige conferência manual do backup. A reversão de código posterior a uma instalação concluída mantém as regras necessárias para versões anteriores.

## Diagnóstico e reparo

Use o terminal administrativo na raiz de uma cópia confiável do pacote descompactada fora do diretório web. Não execute scripts graváveis pelo usuário web como root.

```sh
python3 -I -B installers/apparmor.py diagnose
python3 -I -B installers/apparmor.py repair
```

O primeiro comando somente consulta. Mostra perfil, inclusão, regras, proprietário e modos dos diretórios, contagens de locks, temporários e históricos pendentes. Procura bloqueios com horário de auditoria nas últimas 24 horas no trecho disponível do log local ou no buffer do kernel. A ausência de registros não comprova que houve um envio. Não apaga arquivos. O segundo comando aplica o reparo quando necessário e registra o caminho do backup privado em `/root`. Não reinicia serviços.

Código de saída 0 indica conclusão, 2 indica diagnóstico ou reparo inconclusivo e 1 indica falha. A saída do instalador contém os detalhes da execução. O painel administrativo verifica apenas o acesso do seu próprio processo aos diretórios.

## Regressão

Execute `sh scripts/validate.sh` com Python 3 e PHP. O teste `scripts/test-apparmor.py` usa perfis descartáveis e simula a interface do parser. O teste do instalador em `scripts/test-preserve-installer.sh` usa raiz temporária. Teste a recarga real somente em uma máquina virtual descartável com AppArmor ativo. Verifique uma assinatura de demonstração, os logs, o histórico, a impossibilidade de sobrescrever o documento e a ausência de novos bloqueios antes da promoção.
