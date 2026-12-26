# Liberação excepcional de contato — 2.6.5-rc4

No Controle de Contratos, a ação **Liberar sem validar contato** está junto de **Liberação da selfie**, na coluna de contrato do cadastro sem documento. O endpoint administrativo exige a permissão nativa de clientes, o grupo do atendente, cadastro ativo e modelo disponível. Contratos assinados, anexados ou inativos são recusados. A identidade do cliente deve ser conferida pelo atendimento antes da liberação.

O atendente gera um link privado, com validade de 24 horas, para o UUID escolhido. A tela permite abrir/copiar o endereço e revogar a liberação. Gerar outro link revoga os anteriores. O aplicativo não envia mensagens ao cliente automaticamente.

O link dispensa somente a confirmação dos últimos dígitos do contato. A assinatura, a foto e a detecção de rosto continuam exigidas, salvo liberação independente de selfie. A seleção pública mostra apenas esse cadastro; não libera outros contratos do mesmo CPF. A abertura do link troca a sessão pública, renova CSRF e redireciona para URL limpa. Não escolhe nem assina um contrato automaticamente.

Os tokens usam 32 bytes aleatórios; o banco armazena apenas SHA-256 do token, UUID, operador, datas e consumo/revogação na tabela própria addon_contratos_contact_exceptions. Cada consulta/renderização/upload revalida prazo e revogação. Ao concluir a assinatura, as liberações do UUID são consumidas e a observação do histórico registra a exceção. Solicitações de WhatsApp não são marcadas como contato verificado quando o acesso se deu por exceção.

O link funciona como credencial temporária: quem o receber pode acessar aquele cadastro. Compartilhe apenas pelo atendimento confirmado; não publique o link. Cabeçalhos no-store/no-referrer e redirecionamento reduzem a exposição, mas não apagam o primeiro acesso de logs do servidor/proxy.

Não há alteração em tabelas nativas, documentos anteriores ou dados de telefone. O rollback de código deve preservar a tabela de auditoria. Testes sintéticos cobrem CSRF, contratos assinados, escopo por UUID, revogação de sessão já aberta, consumo após upload e rejeição de reuso; SQL isolado cobre prazo/revogação. Nenhuma liberação de cliente real foi criada nos testes.

No mobile, filtros de data ficam empilhados e os contratos são apresentados em cartões com rótulos e ações completos. O desktop conserva a tabela. Os controles permanecem nativos para abrir o calendário do sistema.
