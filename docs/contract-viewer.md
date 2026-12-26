# Visualização e impressão de contratos — 2.6.5

O modal da Busca e o Controle de Contratos usam visualizar.php, preservando a autenticação administrativa, a permissão nativa de clientes e os grupos do operador. O PDF embutido nativo foi substituído por renderização local de todas as páginas, evitando o recorte de páginas do leitor do iPhone dentro de iframes. O mesmo componente atende desktop e celular, com páginas ajustadas à largura e rolagem vertical até a última página.

- **Baixar contrato** entrega os bytes originais do arquivo autorizado, com Content-Disposition attachment. Nenhum contrato é regravado ou convertido por essa ação.
- **Imprimir contrato** abre mode=print em uma aba independente, contendo somente o documento. O comando de impressão é executado nessa aba, nunca na janela pai da Busca. O CSS de impressão remove controles, nome e mensagens, mantendo apenas as páginas. Se o navegador bloquear a chamada automática, o botão de impressão fica disponível na própria aba.
- **Abrir original** permanece disponível para leitura/impressão nativa ou falha do visualizador.
- Documentos JPEG/PNG antigos continuam disponíveis com os mesmos controles.

PDF.js 6.5.438, build legacy, foi obtido do pacote oficial pdfjs-dist, com SHA-512 do pacote conferido e licenças preservadas. O núcleo e o worker são os mesmos do pacote, renomeados de .mjs para .js sem alterar bytes para compatibilidade de MIME com Apache antigo. Origem, integridade e mapeamento constam em vendor/pdfjs/provenance.json. Não há CDN ou envio do contrato a terceiros durante o uso. Scripts PDF/XFA não são habilitados e isEvalSupported é false.

O renderizador mantém um orçamento de pixels para limitar memória; documentos acima de 200 páginas usam a opção de abrir/baixar o original. A impressão gerada pelo navegador é uma representação visual; para obter o arquivo original assinado, use o download.

Testes: PDF sintético de duas páginas, renderização completa em 390 e 1440 pixels, acesso à segunda página, abertura da impressão em contexto superior independente, ausência de chamadas de impressão na página Suite, controles ocultos em mídia print e PDF impresso com exatamente duas páginas. Testes HTTP verificam autorização, modo de impressão, download original byte a byte e documentos legados. A verificação física do diálogo de impressão no iPhone continua a cargo do piloto.
