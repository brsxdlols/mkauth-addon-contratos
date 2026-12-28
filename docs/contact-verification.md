# Confirmação de contato — 2.6.7

O CPF/CNPJ digitado ou recebido pelo link legado conduz à confirmação dos quatro últimos dígitos de um celular cadastrado. Na ausência de celular válido nos cadastros ativos, usa-se o telefone fixo. Sem contato disponível, a consulta pública permanece bloqueada e orienta atendimento pelo provedor.

A confirmação de qualquer contato existente libera a seleção dos cadastros do mesmo documento por até uma hora, limitada também à duração da sessão PHP. Nenhum cadastro é escolhido automaticamente. A troca de documento limpa a autorização e renova a sessão e o CSRF. Seleção, renderização e armazenamento revalidam a autorização. Alterações no contato cadastrado invalidam a prova anterior.

São permitidas cinco tentativas por documento e sessenta por IP em quinze minutos. Contadores persistem no banco entre sessões, sem armazenar documento ou IP em texto nesses contadores. A tabela própria de limites é provisionada pelo instalador e limpa registros expirados durante as verificações; não há novo cron. A indisponibilidade da proteção bloqueia a confirmação.

Após confirmar o contato, o cliente segue diretamente para a seleção de instalações. A tela opcional de WhatsApp confiável deixa de aparecer nesse fluxo. O painel continua disponível para revisar solicitações existentes. A solicitação aparece no Controle de Contratos, respeitando a permissão nativa de clientes e os grupos do operador. O número nativo não é substituído. O operador deve verificar a solicitação e atualizar o cadastro pelo fluxo nativo quando apropriado; marcar como revisada apenas encerra o aviso. Até três solicitações por documento/dia são aceitas. Nenhuma mensagem externa é enviada por essa funcionalidade.

Quatro dígitos constituem uma verificação adicional limitada, não comprovam posse do telefone nem substituem autenticação forte. O prefixo é exibido conforme solicitado. O link legado pode já ter registrado o CPF no primeiro acesso ao servidor/proxy; o redirecionamento limpo e Referrer-Policy não removem logs anteriores.

## Migração e rollback

O instalador preserva config.php, conexão, modelos locais e documentos. Acrescenta apenas addon_contratos_public_limits e addon_contratos_contact_requests; não altera tabelas nativas. O backup do instalador permite restaurar o diretório anterior e addon.js. No rollback, preserve as duas tabelas de segurança/solicitações; não execute DROP em dados de produção.

O candidato ainda depende de validação humana da câmera/selfie em Android/iPhone e da assinatura completa. Testes automatizados exercitam upload de PDF sintético, sem assinar documentos de clientes. A release definitiva e a atualização de stable-ref aguardam aprovação.
