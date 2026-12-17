# Ajustes homologados do controle de contratos

Pacote 1.6.1; interface 2.6.3. Revisão de 17/12/2026.

## Consulta e filtros

O período de vencimento aceita data inicial, final ou ambas, com limites inclusivos. Ele combina com situação, nome, login, código e CPF/CNPJ; permanece nos links de paginação e nas consultas instantâneas. Contratos sem prazo informado ficam fora de um período filtrado. Datas inválidas ou invertidas são rejeitadas. O botão Limpar período remove somente as datas.

Busca, situação, vencimento e itens por página ficam em um bloco alinhado e responsivo. Assinatura do provedor e download ficam em uma linha de ações separada. A tarja agregada de atenção foi retirada; os indicadores de situação permanecem.

## Seleção pública da instalação

Cada instalação mostra separadamente sua situação cadastral e a situação do documento: Não assinado, Contrato ativo, A vencer, Vencido ou Documento cadastrado, com cores distintas. As datas são lidas do histórico ou da anexação manual. A simples existência de um arquivo não comprova assinatura ou vigência. Cadastros inativos e documentos já existentes continuam protegidos contra uma nova assinatura sobre o arquivo anterior.

## Documento em modal na Busca

O indicador de uma instalação que possui documento abre o visualizador administrativo `visualizar.php`. Baixar devolve os mesmos bytes do documento salvo; Imprimir utiliza o navegador; Detalhes abre o controle de contratos filtrado pelo UUID daquela instalação. PDF, JPG e PNG existentes são preservados, incluindo a ponte de leitura dos anexos privados antigos da Busca. Não há regeneração do PDF, aplicação retroativa de assinatura ou escrita de histórico ao visualizar.

Todas as requisições do visualizador e do download exigem sessão administrativa nativa, permissão de clientes, operador existente e grupo permitido. O caminho do arquivo é resolvido no servidor a partir do UUID; não é aceito caminho fornecido pelo navegador. Sem documento, o indicador mantém o acesso aos detalhes. A integração na Busca é distribuída pelo repositório Dashboard Busca Suite.

O botão Imprimir tenta acionar o visualizador PDF do navegador e oferece a alternativa do ícone de impressão ou de abrir o documento em outra aba. A disponibilidade da impressão depende do navegador e dos dispositivos configurados; a rotina não envia trabalhos automaticamente para uma impressora.

## Assinatura do provedor

Atualizar assinatura abre primeiro um modal com a imagem atual. Alterar assinatura abre a seleção de arquivo e mantém a validação, confirmação, CSRF e gravação já existentes. Abrir ou fechar a prévia não altera a imagem nem documentos emitidos.

## Validação e preservação

Os ajustes foram testados em ambiente isolado e aplicados como piloto na Quality, onde o responsável confirmou o funcionamento e autorizou a publicação. Os testes abrangem intervalo inclusivo, filtros combinados, limites e paginação; estados da instalação; prévia antes de abrir o seletor de arquivos; vínculo do indicador ao UUID; respostas HTTP do visualizador; download com bytes idênticos; documentos legados; acesso sem login negado; preservação de modelos e documentos na instalação e no rollback. A verificação do piloto comparou hashes da assinatura do provedor e dos documentos existentes sem modificá-los.

A correção anterior de acesso dos atendentes continua usando `perm_clientes`, sem exigir `perm_numClientes` e sem alterar permissões no banco. Também permanecem as limitações de identificação por CPF e de validação criptográfica documentadas na consolidação anterior.

## Atualização e retorno

O instalador oficial preserva configurações, modelos locais, assinaturas e documentos e cria o backup do addon. O arquivo `installers/stable-ref` aponta ao commit de código validado. Para retorno do addon, usar `sh installers/rollback.sh` com o backup correspondente, conforme a documentação do projeto. O retorno da integração da Busca utiliza o backup da Suite. Nenhuma restauração de arquivo deve apagar documentos novos nem substituir tabelas de contratos.
