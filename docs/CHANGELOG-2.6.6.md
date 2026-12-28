# Controle de Contratos 2.6.6 · pacote 1.6.4

Versão estável homologada. Mantém os modelos personalizados, a conexão nativa e a configuração local.

## Mudanças

- A listagem e o ZIP usam a mesma conexão, diretório configurado, permissão de clientes, grupos, UUID e seleção de documentos dos cadastros ativos. O download individual revalida o grupo e o arquivo solicitado.
- ZIP temporário exclusivo, subpasta por UUID, verificação de espaço, fechamento, contagem e comparação SHA-256 de cada arquivo antes da entrega. Erros interrompem a entrega. O log do servidor registra operador, quantidade e resultado da transmissão. A conferência adicional aumenta o trabalho de leitura em acervos grandes.
- A assinatura registra histórico e consumo dos IDs usados em uma transação. Outras autorizações ainda válidas do mesmo tipo e UUID expiram. O mecanismo exige tabelas transacionais para reversão integral. Em falha após guardar o PDF, o arquivo e o marcador de recuperação com IDs ficam preservados. O operador deve conferir histórico, arquivo e liberações antes de regularizar. Não repetir o envio.
- Painel e renovação usam o maior ID de histórico por UUID. Isso pode mudar o vencimento exibido em cadastros antigos cujo último registro encurtou o prazo. Nenhuma data antiga foi regravada. Novas vigências respeitam o último dia do mês. Prazos inválidos são recusados. A assinatura inicial mantém 12 meses.
- Não há migração de dados. O instalador permanece compatível com a atualização por referência estável.

## Verificação local

- PHP 7.1.1 no Windows. Sintaxe de 85 arquivos, exportação com diretório personalizado, grupos, homônimos, conteúdo e rejeição de arquivo vazio. Conferido 31/01/2028 mais um mês em 29/02/2028. O teste de links simbólicos rodou no Linux.
- Ubuntu com PHP 8.3 e MariaDB 10.11 por socket privado. Validação geral, oito downloads em paralelo com sessões simuladas, bloqueio de usuário sem permissão, acesso individual, teste HTTP de assinatura sintética, concorrência de upload, contato, suporte, selfie, datas, reversão parcial simulada e seleção por UUID aprovados.
- Instalação nova, atualização, rollback e falha forçada em diretório descartável passaram com preservação de documentos, configurações, modelo e assinatura fictícios. Modelos verificados separadamente em InnoDB e MyISAM. A imagem de teste astronaut-test.png é a amostra pública da NASA distribuída com scikit-image v0.19.3.
- Na homologação, a seleção por UUID foi verificada em InnoDB e TokuDB. O acesso sem sessão aos dois backups foi redirecionado. Nenhum contrato real foi assinado nos testes automatizados.
