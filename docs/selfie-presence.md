# Presença de rosto na selfie — candidato 2.6.5-rc2

A selfie é enviada ao próprio servidor MK-AUTH para detecção local de rosto. Usa PHP/GD existente e o modelo pico/facefinder distribuído localmente com licença MIT e origem/checksums em vendor/pico/provenance.json. Não requer API externa, navegador específico, Python, OpenCV ou serviço adicional. O processamento usa miniatura de até 320 pixels e limite de execução; não altera a foto incorporada no PDF.

O endpoint exige sessão pública, contato confirmado, CSRF e seleção por UUID. A autorização da selfie dura dez minutos e é vinculada à seleção e ao hash dos bytes recebidos. O envio final exige a mesma foto validada. Trocar CPF limpa as autorizações. Fotos inválidas, provas expiradas e seleção diferente são recusadas. Os arquivos temporários são descartados pelo ciclo normal do PHP; nenhuma selfie adicional é mantida fora do PDF por essa validação.

Após três falhas de validação, o cliente recebe orientação para falar com o provedor. Falha técnica do detector também orienta atendimento, sem dispensar automaticamente a verificação.

## Exceção administrativa

No contrato sem documento, o link **Liberação da selfie** abre uma confirmação administrativa. A permissão nativa de clientes e os grupos do atendente continuam obrigatórios. A liberação é por UUID, exige POST/CSRF, dura 24 horas e pode ser revogada. Continua sendo obrigatório enviar uma foto decodificável. Não se permite liberar contratos já assinados, anexados, inativos ou sem modelo disponível.

O banco próprio addon_contratos_selfie_exceptions registra operador, data, vencimento e consumo. A observação do histórico da nova assinatura indica a exceção utilizada; o PDF continua com a formatação anterior. Após o armazenamento bem-sucedido, as liberações pendentes daquele UUID são consumidas. Dados e contratos anteriores não são modificados.

## Limitações

Detecção de presença não reconhece identidade, não compara a pessoa com o documento e não garante prova de vida. Há falsos positivos e falsos negativos, inclusive com iluminação, enquadramento e câmeras ruins. A liberação assistida atende esses casos. A validação da foto enviada também não transforma o PDF gerado no navegador em documento inviolável contra um cliente malicioso; isso exigiria composição e validação integral no servidor. Não apresentar esta funcionalidade como biometria ou autenticação forte.

Testes usam uma imagem de rosto pública (astronauta NASA, distribuída pelo scikit-image v0.19.3), imagens vazias, ruído, objetos geométricos e dados inválidos. A câmera física de Android/iPhone e a assinatura completa por cliente ainda precisam ser verificadas pelo provedor no piloto.
