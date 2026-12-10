# Cantinho Gestão — Planejamento

## Etapa 01 — Fundação

- Autenticação com nome de usuário e senha.
- Identidade inicial do sistema e integração do Vuetify.
- Dashboard gerencial inicial.

## Etapa 01.1 — Central de Recepção

- Tema dark centralizado no Vuetify para a operação.
- Menu lateral com os módulos operacionais do restaurante.
- Página `/recepcao` priorizada para uso em tablet horizontal.
- Indicadores compactos derivados dos dados demonstrativos.
- Reservas, fila de espera, mapa de 50 mesas, fila de primeiros pedidos e alertas da cozinha.
- Interações locais para confirmar chegada, selecionar mesas compatíveis e simular acomodação.
- Diálogos demonstrativos para detalhes de mesa e acomodação.
- Nenhuma persistência, migration de negócio ou integração com o SisFood nesta etapa.

## Próximas etapas

## Etapa 01.2 — Operação independente do SisFood

- A Central de Recepção permanece como tela operacional principal e mantém o layout atual.
- As mesas possuem controle operacional próprio, independente de pedidos, comandas ou integração com o SisFood.
- Os status operacionais utilizados são Livre, Reservada e Ocupada.
- Ao acomodar uma reserva ou cliente da fila, a mesa é registrada como Ocupada.
- Cada acomodação gera um registro independente na fila de primeiros atendimentos.
- A fila de primeiros atendimentos não altera nem depende do status da mesa.
- Não haverá controle de abertura ou fechamento de comandas nesta etapa.
- O atendimento será confirmado manualmente em uma futura interface do salão.
- A confirmação de limpeza será realizada futuramente por uma interface mobile dos auxiliares.
- Liberar fisicamente uma mesa não representa o fechamento da comanda.

- Modelagem e persistência de reservas, mesas e eventos.
- CRUD de funcionários e permissões operacionais.
- Fluxos de limpeza e comunicação interna persistidos.
- Painel TV somente leitura.
- Integrações e notificações, caso estejam disponíveis no futuro.

## Etapa 01.3 — Auxiliar de Salão (removida)

- Criada a página mobile /auxiliar-salao, preservando a Central de Recepção.
- O auxiliar visualiza as 50 mesas com números grandes e filtros para Ocupadas e Aguardando limpeza.
- O fluxo operacional registra: cliente saiu, início da limpeza, mesa limpa e liberação manual.
- A confirmação da limpeza registra data, horário e funcionário autenticado responsável.
- A mesa só volta para Livre após a conferência manual da comanda anterior.
- A liberação física não representa fechamento de comanda e não consulta nem integra o SisFood.
- A página reutiliza o cadastro operacional existente de mesas.

## Etapa 01.4 — Evolução do fluxo de limpeza (removida)

- Estados operacionais de limpeza: Aguardando limpeza, Em limpeza e Limpeza concluída.
- O auxiliar pode iniciar a limpeza diretamente após confirmar que os clientes saíram.
- Mesas aguardando limpeza podem ser assumidas por qualquer auxiliar disponível.
- A atribuição da limpeza é protegida no servidor para impedir dupla assunção simultânea.
- Início, conclusão, funcionário responsável e duração da limpeza são persistidos.
- A recepção pode solicitar limpeza e acompanha os estados no mapa.

## Revisão do escopo — Auxiliar de Salão

- O módulo Auxiliar de Salão e o fluxo operacional de limpeza foram removidos do produto.
- O mapa de mesas volta a trabalhar somente com os estados Livre, Reservada e Ocupada.
- As migrações históricas de limpeza são preservadas; uma nova migração normaliza os registros antigos e remove os campos específicos.
- As telas são preparadas para atualização periódica das situações operacionais.

## Etapa 02 — Módulo de Compras

- Cadastro persistente de listas de compras e seus itens.
- Controle de situação, quantidades decimais, unidades, categorias e preços opcionais.
- Indicadores de itens pendentes, comprados, valores informados e produtos sem preço.
- Marcação de produtos comprados com usuário e data do registro.
- Edição, exclusão com confirmação, finalização e duplicação de listas.
- Compartilhamento manual por WhatsApp usando link `wa.me`, sem API externa ou envio automático.
- Sem integração com estoque, fornecedores, notas fiscais ou controle financeiro nesta etapa.
