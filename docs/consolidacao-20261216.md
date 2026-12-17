# Consolidação de Contrato Digital e Controle de Contratos

Bruno Fontes – Network Consulting | VPS CLOUD

Pacote de instalação 1.6.0; identificação visual do addon 2.6.0. Revisão de 16/12/2026. A Quality Telecom foi utilizada apenas para leitura/comparação. Nenhuma alteração desta revisão foi aplicada à sua produção.

## Diagnóstico da comparação

A comparação foi realizada contra a `main` oficial e os arquivos efetivamente instalados na Quality. `boas_vindas.php`, `contrato.php`, `functions/dados_contrato.php`, `upload.php` e `js/contrato.js` possuíam diferenças relevantes. O seletor público, a consulta administrativa, a autorização multicadastro e a API auxiliar estavam presentes somente na produção. Os arquivos de homologação específicos de um cliente foram excluídos da consolidação: exemplos e identificadores de produção não fazem parte do pacote.

O `login.php` de produção era igual ao oficial: a seleção V2.9 estava distribuída entre a entrada, o seletor e a consulta contratual. Não bastava copiar apenas esse arquivo. O upload de produção tinha o lock e a proteção contra sobrescrita, mas sua validação de token era opcional; a submissão antiga por UUID continuava possível. A nova submissão exige o contexto da seleção e CSRF.

Havia dois controles independentes. A Busca percorria todos os clientes, consultava históricos individualmente e carregava todas as linhas no navegador. O addon oficial também enviava o conjunto inteiro para o JavaScript e escondia a paginação quando um filtro era usado. A pesquisa oficial não incluía CPF/CNPJ. Isso explica o congelamento ao abrir/filtrar listas grandes.

Foi identificada ainda uma terceira origem histórica de anexos: a estrutura privada antiga da Busca (`dashboard_am_contract_attachment` e `contract-uploads`), distinta da assinatura digital e da anexação manual oficial. Ela recebe uma ponte de leitura, com acesso administrativo e grupos verificados. Nenhum documento é copiado e nenhum registro artificial é criado em `sis_contrato_anexo`. O acesso ao histórico anterior permanece disponível quando a Busca está instalada. Novas anexações entram pelo controlador oficial; os links antigos de visualização continuam protegidos.

## Alterações implementadas

* Atalho Contratos, indicadores de vigência e endereços antigos da Suite levam ao controlador oficial. O indicador e os links de anexação mantêm o UUID da instalação selecionada. O indicador utiliza o mesmo catálogo; erro na consulta aparece como indisponibilidade, não como ausência de contrato.
* Paginação de 25/50/100 registros aplicada no servidor antes da resposta ao navegador. Filtros e página são preservados nos links. Pesquisa por nome, login, código e CPF/CNPJ com ou sem máscara. A busca a partir de um cliente selecionado permite pesquisar novamente o conjunto.
* Leituras do catálogo em lote, sem consulta de histórico por cliente, sem carregar texto integral de todos os modelos e sem calcular hash de todos os PDFs para desenhar a tabela. O catálogo ainda precisa examinar metadados do conjunto para classificar documentos legados; não é alegado que a consulta fria lê somente 25 registros no banco. Cache privado de 45 segundos, separado por grupos/data/instalação, com expiração e limites de entradas/volume, reduz repetições.
* JavaScript com debounce, uma consulta em andamento e aproveitamento somente do filtro/página mais recente. Não existe envio de todos os contratos ao navegador. A sessão administrativa é liberada antes de diagnóstico e processamento da listagem.
* CPF/CNPJ consulta todas as instalações sem `LIMIT 1/2`, agrupamento por documento ou escolha automática do primeiro resultado. UUID, código, login, CPF e modelo permanecem ligados ao token em todas as etapas. Alteração posterior do modelo/cadastro invalida a seleção. Ausência de seleção com contexto de consulta retorna 409; sessão/token inválidos retornam 403.
* Instalações inativas, sem login/identificação, sem modelo válido ou com documento existente não podem assinar; as mesmas regras são verificadas no servidor. O seletor mostra código, endereço, bairro, cidade, plano, ativação e bloqueio. A consulta administrativa mantém identificação V2.3 e não grava documentos, histórico, modelos ou dados de clientes.
* Sessão pública exclusiva `MKA_CONTRATOS_PUBLIC`, separada da sessão nativa administrativa. Tokens por seleção permitem duas abas com instalações distintas, sem substituir o contexto uma da outra. Tokens expiram, são limitados em quantidade e são consumidos após o envio concluído. Não são enviados em URL.
* Assinatura, selfie e geração paginada do PDF preservam a lógica homologada da Quality. UUID/token/CSRF seguem no corpo do upload. Nome enviado pelo navegador não determina a identidade nem o destinatário da confirmação.
* Bloqueio `.anexo.lock` compartilhado pela assinatura digital e anexação manual. Arquivos existentes PDF/JPG/JPEG/PNG, inclusive extensões em maiúsculas, impedem nova gravação. Há verificação de tamanho real, estrutura básica do PDF e detecção existente de páginas brancas por imagens. O PDF verificado é renomeado na área temporária e publicado com `link()` sem substituição: outro escritor não pode ser sobrescrito silenciosamente. Se o sistema de arquivos não permitir essa operação, o envio falha de forma segura.
* Histórico só é informado como concluído após sucesso. Falha de histórico preserva o PDF e a intenção de recuperação `.contrato-history-pending.php`, sem resposta 201. O arquivo de recuperação não contém senha, token, selfie ou assinatura. Repetições não removem a intenção anterior. A retomada exige revisão administrativa; não são criados históricos retroativos automaticamente.
* Vigências de anexos e histórico continuam prioritárias; mtime permanece fallback de leitura para documentos legados. A ausência atual de modelo não invalida automaticamente um documento já existente. A política anterior de 12 meses continua apenas para novas assinaturas digitais; a instalação não recalcula contratos antigos.
* Permissões nativas e grupos de clientes são verificados; renovação tem CSRF e usa login/UUID consultados no servidor. Logs públicos de eventos ficam limitados e não armazenam dados pessoais ou tokens. Diretórios nativos existentes de documentos e logomarcas mantêm proprietário e permissões.

## Decisão sobre identificação pública

O responsável escolheu manter somente CPF/CNPJ na entrada pública, sem senha da Central e sem exigir e-mail/SMS. **Isso identifica o cadastro, mas não comprova a identidade de quem acessa.** Uma pessoa que conheça o documento poderá iniciar a consulta/seleção. Tokens, sessão e CSRF impedem troca de contexto, reenvio e manipulação da instalação, mas não substituem identificação do titular. Essa limitação é expressa; não é apresentada como autenticação forte nem como prova criptográfica de assinatura.

## SQL e dados existentes

Consultas por CPF/CNPJ são preparadas e retornam todos os cadastros. `LIMIT 1` permanece somente em contexto de operador/permissão ou cadastro/modelo já identificado. Histórico não usa outro UUID como fallback apenas porque um login coincida. O instalador prepara idempotentemente somente as tabelas próprias de histórico/anexação e mantém a política de preservação/proveniência de modelos. Não há `ALTER TABLE` de tabelas nativas nem migração dos documentos existentes.

Assinatura digital continua em `contrato_UUID.pdf` e `sis_contrato_historico`. Anexação oficial continua com arquivo próprio e `sis_contrato_anexo`. A ponte da Busca é somente leitura. Não há duplicação de PDF, conversão automática entre essas origens ou mudança das datas originais.

## Testes executados e alcance

Os testes locais foram executados em diretórios isolados no servidor de demonstração, usando PHP 7.1.1. Não foram usados clientes reais para testes destrutivos. Consultas reais usaram bancos temporários exclusivos, removidos ao final. InnoDB e TokuDB passaram na seleção com sete instalações; o provisionamento/preservação de modelos passou em InnoDB e MyISAM. JavaScript foi executado em Node para verificar os dados de upload e o controle de requisições.

| Cenários do pedido | Resultado e evidência |
|---|---|
| 1–4: uma a cinco ou mais instalações | Seleção pura testada de 1 a 7; HTTP lista 10; SQL real retorna 7 sem truncar. |
| 5: CNPJ com múltiplas instalações | Normalização de CNPJ e consulta preparada com sete cadastros em banco isolado. |
| 6–7: ativas/inativas, assinadas/pendentes | Seleção HTTP recusa inativa, documento existente e anexo privado legado, preservando os irmãos válidos. |
| 8–12: cadastro/login/modelo inválido ou vazio | Fixtures dos dois cenários originais e validação de texto/entidades em branco; nenhuma escolha de outro cadastro. |
| 13–14: seleção individual e ambiguidade | Cada ID/UUID é selecionado individualmente entre sete; ambiguidade 409 e ausência de seleção HTTP não escolhem o primeiro. |
| 15–18: desativação, assinatura existente e sobrescrita | Backend recusa; PDF/JPG/PNG/JPEG existentes mantêm bytes; upload multipart repetido não duplica histórico. |
| 19–20: uploads simultâneos e anexação manual | Dois processos PHP independentes produzem exatamente um PDF/histórico; lock compartilhado com anexação manual recusa concorrente. |
| 21–23: inválido, branco, tamanho excessivo | PDF malformado e arquivo acima do limite recusados; classificador de PDF branco validado com imagens GD. |
| 24: renderização integral | Adaptadores de variáveis, produtos/serviços, escapes e propagação de falha testados; gerador de variáveis nativo não foi substituído. |
| 25–27: assinatura, selfie e geração visual | Lógica homologada de produção consolidada; metadados/token/CSRF testados no JavaScript. Não houve nova captura física de câmera nem homologação visual em todos os dispositivos nesta revisão. |
| 28–31: gravação, histórico e falhas | Upload HTTP real de arquivo de teste retorna 201; bytes exatos; falha de histórico preserva PDF/intenção; falha de escrita não publica documento. HTTP usa banco/histórico/renderer de fixture; SQL nativo preparado é testado separadamente. |
| 32–35: expiração, token/UUID e outro cadastro | HTTP recusa CSRF errado, token expirado, UUID trocado e modelo alterado; duas abas mantêm UUIDs distintos; sessão administrativa permanece intacta. |
| 36–38: anexação PDF/JPG/PNG | Tipos de arquivos validados; anexação PNG por multipart HTTP; proteção contra substituição para todas as extensões. |
| 39–40: legado sem histórico e modelo ausente | Leitura conserva mtime/datas e não invalida documento pelo modelo atual; anexo sem prazo não recebe vencimento inventado. |
| 41: consulta administrativa | Código sem operações de gravação contratual/cadastral, sem DDL e sem referência de homologação de cliente real. |
| 42–45: atualização e preservação | Instalação nova, atualização consecutiva, rollback e falha de instalação em fixture preservam hashes dos arquivos/configurações e proprietário/modo dos diretórios nativos. |

Os testes de renderização são fixtures isoladas, não provas de autenticidade do titular nem validação criptográfica de assinatura. Não se inventam medições de desempenho ou testes de hardware não executados. A validação final do GitHub deve passar antes de mover as branches oficiais e o `stable-ref`.

## Instalação, rollback e pendências

O comando oficial da Suite permanece `install-from-github.sh` na `main`. A Suite executa o instalador oficial de contratos, que resolve `installers/stable-ref`; código validado deve ser publicado antes de mover essa referência. O pacote do addon é 1.6.0 e sua versão visual/cache de assets é 2.6.0.

Backups anteriores à substituição, validação de sintaxe e restauração em falha continuam no instalador. Para rollback do addon, utilizar `installers/rollback.sh` do pacote com o backup registrado. Ele restaura código/configuração sem restaurar bancos ou sobrescrever documentos. Reverter para uma versão antiga reintroduz as limitações de seleção/upload; não apagar PDFs para forçar nova assinatura. Backups de código podem conter configuração local e devem permanecer privados.

Uma intenção de histórico pendente exige conferir o PDF preservado, o registro correspondente e a data real antes de recuperação. Não reproduzir o upload nem fabricar registro manual em `sis_contrato_anexo` para uma assinatura digital.

Permanecem: a limitação de identificação por CPF escolhida pelo responsável; nova homologação física de câmera/selfie nos dispositivos utilizados; validação criptográfica de documentos quando for exigida; e revisão administrativa de qualquer envio que encontre falha no histórico. A consulta fria do catálogo ainda examina metadados do conjunto de clientes/arquivos legados, embora o navegador receba somente a página.

## Changelog

1.6.0 / interface 2.6.0: controlador único, CPF/CNPJ e paginação no servidor, consultas em lote e cache limitado, seleção multicadastro vinculada, sessão pública separada, proteção obrigatória de contexto/CSRF, gravação sem sobrescrita com recuperação de histórico, leitura dos anexos privados antigos, preservação de modelos/vigências e testes de concorrência/instalação.

## Arquivos alterados

A relação completa é mantida em `docs/arquivos-consolidacao-20261216.md`, incluindo a integração na Suite. Não inclui arquivos de produção específicos de clientes nem credenciais.
