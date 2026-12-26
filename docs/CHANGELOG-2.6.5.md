# 2.6.5 (pacote 1.6.3) — consolidado da Quality

- Carregamento explícito da configuração no backend público, preservando CONTRATOS_DIR local.
- Seleção centralizada em Flexbox, identidade azul nas telas públicas, primeiro nome e CPF/CNPJ mascarado, nova ilustração local.
- Link legado redireciona para login limpo e consulta POST/CSRF, sem selecionar contratos automaticamente.
- Confirmação dos quatro últimos dígitos de contato existente, alternativa de telefone fixo, autorização para todos os cadastros do documento e limites persistentes de tentativas.
- Solicitação de WhatsApp confiável com aviso interno e revisão administrativa, sem sobrescrever o telefone nativo.
- Detecção local de rosto no servidor e prova vinculada à foto/UUID; bloqueio de fotos vazias e orientação de atendimento após falhas.
- Liberação administrativa por contrato não assinado, por 24 horas, revogável e auditável; a foto continua obrigatória.
- Instalador provisiona somente tabelas próprias e preserva o SDK nativo local em atualizações, além da configuração e dos documentos.

Validação automatizada: endpoints HTTP/CSRF/UUID, seleção de dez cadastros, upload sintético, preservação e corrida de documentos, catálogo paginado, instalação/atualização/rollback, SQL InnoDB/TokuDB, limites de contato e detector local. O provedor informou a homologação na Quality e solicitou distribuir o mesmo pacote pelo instalador da Suite. Os testes automatizados não substituem as condições de câmera e impressão de cada aparelho.

- Botão “Não lembro” revela os canais nativos de suporte, sem dispensar a confirmação de contato.
- Correção de box-sizing no corpo das telas públicas elimina a altura excedente causada pelo padding, preservando rolagem quando o conteúdo realmente ultrapassa a tela.

- Filtros de data empilhados e cartões com ações completas no mobile; tabela preservada no desktop.
- Liberação excepcional de contato por link privado, limitada a um UUID e 24 horas, revogável e auditada.

- Orientação da selfie com pictograma SVG neutro e saudação sem referência a gênero; cache dos assets versionado pelo manifest.

- rc6: botão Voltar centralizado, com seta e área mínima de toque.
- rc7: visualizador PDF local completo para desktop/mobile, download original e impressão isolada do contrato, sem imprimir a Busca.
