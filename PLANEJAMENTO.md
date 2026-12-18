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

## Etapa 03 — Despesas e controle financeiro

- Cadastro configurável de categorias financeiras.
- Cadastro persistente de despesas com tipo, evento, fornecedor, vencimento e forma de pagamento.
- Listagem filtrável por período, evento, categoria, tipo, situação, pagamento e descrição.
- Indicadores de despesas totais, almoço/evento, fixas, outras, pagas, pendentes e vencidas.
- Marcação de despesas como pagas e cancelamento com usuário e data de operação.
- Estrutura preparada para comprovantes, despesas recorrentes, integração com compras e fechamento financeiro.
- Recorrências, integração automática com compras e fechamento por evento ficam para as próximas etapas.

## Etapa 04 — Equipe, escalas e diárias

- Cadastro persistente de funcionários com nome, contato, função principal e funções adicionais.
- Controle de valor padrão da diária, chave Pix, observações e situação ativo/inativo.
- Listagem com busca, filtro por situação, paginação, edição e confirmação para inativação/ativação.
- Menu administrativo `Equipe` criado para receber as próximas telas de funções, escalas, pagamentos e histórico.
- Escalas, confirmações, controle de presença, pagamentos parciais e integração com despesas ficam para as próximas etapas.

## Etapa 05 — Central de Eventos

- Cadastro persistente de eventos particulares com cliente, data, horários, convidados, modalidade, espaço e observações.
- Controle das situações comerciais e valores contratados, recebidos e saldo a receber.
- Central com indicadores, pesquisa, filtros por tipo/situação, cards de próximos eventos e agenda mensal.
- Menu `Eventos` criado com acesso à Central de eventos.
- Detalhamento por abas, modelos de cardápio, versões de orçamento, WhatsApp, PDF, checklist e integrações ficam para as próximas etapas.

### Entregue nesta etapa

- Campos contratuais no cadastro de eventos, incluindo CPF do locatário, valor por pessoa, quantidade mínima, cardápio, pagamento, bebidas e taxas.
- Geração de contrato em PDF a partir dos dados do evento, com identificação e assinatura do LOCADOR Cantinho da Costela.
- Compartilhamento do contrato por arquivos no dispositivo quando suportado; fallback para abertura do WhatsApp com a mensagem e o link do contrato.
## Etapa 06 — Permissões por usuário

- Cadastro de permissões individuais em `/administracao/permissoes`.
- Catálogo inicial por módulo: Monitoramento, Central de atendimento, Atendimento do salão, Mapa de mesas, Compras, Eventos, Despesas, Funcionários e administração de permissões.
- Seleção de usuário, acesso total, seleção por grupo e gravação no PostgreSQL.
- Menu lateral filtrado conforme as permissões liberadas.
- Rotas de consulta e alteração protegidas por middleware no backend.
- Usuários ainda sem configuração explícita mantêm o acesso legado completo para evitar bloqueio dos usuários existentes.

## Etapa 07 — Empacotamento com Docker

- Ambiente Docker com PHP 8.3, Apache e PostgreSQL 16.
- Build automático dos assets Vue/Vite durante a criação da imagem.
- Persistência do banco e dos arquivos enviados em volumes Docker.
- Scripts para iniciar e parar o sistema no Windows.
- Documentação para instalação local e acesso pela rede.
