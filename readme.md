# App Conferência V3 – MegaG

Aplicação web modernizada desenvolvida para suportar e agilizar processos logísticos no armazém. O App foca fortemente na experiência **Mobile First (Web App)**, desenhado para coletores de dados e smartphones. Integrado diretamente ao **ERP Consinco** utilizando **PHP + Oracle (PL/SQL)**.

A plataforma substitui operações manuais demoradas por métodos ágeis de validação (QR Code, Código de Barras GS1-128) e traz um layout imersivo focado em produtividade para os utilizadores de chão de fábrica.

---

## 📌 Objetivo do Projeto

Centralizar, rastrear e controlar o fluxo logístico operacional, garantindo:
- Validação instantânea de cargas e itens separados no armazém.
- Controle rigoroso por módulo, carga e linha de separação (quebra).
- Integração e atualização em tempo real de informações sensíveis do armazém.
- Interfaces minimalistas, com "inputs colossais" desenvolvidos para facilitar a operação com luvas ou telas compactas.

---

## 🏗 Estrutura da Aplicação e Módulos

O sistema é dividido basicamente em **três grandes pilares de operação**, guiados pelo menu principal da aplicação e administrados por *Controllers* orientados as regras de negócio:

### 1. 🚚 Módulo de Carregamento (Auditoria e Expedição)
Gerencia a validação das cargas montadas, a liberação de docas e também o fluxo de auditoria/prevenção de perdas. Suas principais funções incluem:
- **Autenticação da Carga e Doca:** O conferente lê/digita o número da carga, o sistema busca a qual empresa ela pertence e atrela opcionalmente à doca.
- **Validação de Transbordo / Placa de Veículo:** Checagem rigorosa para evitar carregamentos em veículos não autorizados.
- **Carregamento por Linha de Separação:** Direciona os itens de uma determinada linha da transportadora para conferência.
- **Registro de Divergências:** Permite ao conferente sinalizar falhas de peso/quantidade, criando ressalvas e registrando observações na carga antes da expedição.
- **Fluxo de Prevenção de Perdas:** Módulo para auditores revisarem cargas sinalizadas ou pendentes, decidindo sobre a liberação do conferente.

### 2. ⚖️ Módulo de Pesáveis (ConfSepara)
O coração da manipulação de alto volume (ex: Frigorificados, Frios, Perecíveis). Garante que a separação feita pela equipe esteja correta e bate com o peso e lote requeridos via código GS1-128 da indústria:
- **Autenticação de Carga via QR Code:** O operador inicia o processo bipando apenas o QR Code principal da carga (`seqcontroletq`), que já resolve a Carga e Linha requerida no banco de dados.
- **Suporte a Quebras Multiplas:** Uma implementação inteligente para identificar dinamicamente sub-divisões (Quebras) da linha de separação, agrupando lotes.
- **Leitura em Cadeia (Cliente + GS1-128):**
  - **Cliente (Mapa):** Lé a etiqueta colada pelo armazém identificando a solicitação do lojista.
  - **Fornecedor (GS1-128):** Realiza uma decodificação do código da balança comercial da caixa onde o sistema extrai o Peso (KG) e Lote diretamente do código, preenchendo as informações automaticamente para bater com a etiqueta do cliente.
- **Lista de Produtos Limitada:** Existe uma lista sintética apresentando o andamento da conferência, mas visualização requer aprovação automática (via Permissão atrelada ao perfil) ou aprovação logada de um *Gestor*.
- **UI de Alta Visibilidade (Color Coding):** O App trabalha com códigos visuais e faixas sonoras de acerto (Success) ou erros (Warning/Danger) para otimizar o acompanhamento sem necessidade contínua de olhar a tela.

### 3. 🎯 Módulo de Relatórios (Disponível p/ Gestão)
Embora minimizado para os operadores no chão de fábrica, há suporte estrutural no backend para geração de relatórios de conferência (`relatoriosgconfsepar.php`) focados no percentual de conclusão e análise de perdas por operador/linha.

---

## 🔐 Controle de Autenticação e Sessão
Toda operação no app é rigidamente controlada. A autenticação (`logincontroller.php`) baseia-se em um esquema que valida `usuário` e `senha` via banco Oracle (`fn_validaususenha`) retornando dados demográficos do produtivo:
- Matricula / CodProdutivo
- Área e Perfil de Acesso
- A interface da tela de Login é protegida contra *Autofill* moderno de navegadores (ex: Chrome/Safari), impedindo logins acidentais sem verificação prévia do centro de custo ou número da empresa operante.

---

## 🛠 Arquitetura e Tecnologias

- **Backend (API):** PHP nativo orientado à integração PL/SQL (uso do `PDO`). MVC Simplificado e enxuto.
- **Frontend (View):** HTML5, jQuery (AJAX Handling) + CSS Customizado Moderno (Fontes Google "Inter", Padrão Mobile). Bootstrap 5 como base estrutural.
- **Database:** Oracle DB, com lógica transacional inteiramente delegada via Packages Legadas/Específicas (ex: `megag_pkg_confsepar`).

---

## 🐛 Histórico de Correções e Bugs Fixados

### Correção de Login no Google Chrome (04/03/2026)
Foi corrigido um bug onde o sistema não realizava o login usando o navegador Google Chrome no modo normal devido ao preenchimento automático (Autofill) de senhas.

**Causa do Problema:**
O recurso de preenchimento automático (Autofill) do Google Chrome ignorava atributos como `autocomplete="off"` e preenchia invislvamente o campo de senha. A lógica de login (`v_senha.val() == ''`) encontrava um valor preenchido pelo navegador e pulava diretamente para a validação da Senha. Como a variável `nroempresa` estava vazia (pois ela só é preenchida após a primeira validação do produtivo), ocorria um erro no banco de dados e a tela ficava travada, sem feedback para o usuário.

**Solução Implementada:**
1. **Verificação de Visibilidade (AJAX):**
   No arquivo `assets/ajax/login001.js`, alteramos a validação de fluxo para checar se o campo de senha está oculto no layout HTML, em vez de depender apenas do valor preenchido.
   - Antes: `if (v_senha.val() == '' && v_nroempresa.val() == '')`
   - Depois: `if (v_senha.parent().hasClass('d-none'))`
2. **Correção de Sintaxe de Erro no AJAX:**
   Corrigido um erro de sintaxe na função de callback de erro (`error: function(...)`) dentro da chamada `$.ajax`.
3. **Buster de Cache no Login:**
   Adicionado um cache buster (`login001.js?v=<?= time() ?>`) na página `view/login.php` para forçar a atualização imediata dos scripts nos navegadores de todos os usuários.

### Ajustes no Fluxo de Conf. Separação e Interface (04/03/2026)
Refatorações estruturais e visuais solicitadas pela equipe operacional/gestão para melhorar o dia a dia da conferência.

**Modificações Realizadas:**
1. **Remoção de Entrada Manual e Leitura Exclusiva via QR (Início):**
   - Removida a aba de digitação "Manual" na tela `inicioconfsepar.php` (que solicitava Nro Carga e Lote manualmente).
   - O processo de inicialização de carga agora é feito única e exclusivamente via bipagem do QR Code principal (`seqcontroletq`).
2. **Busca e Início Automático de Lote via QR Direto nas Letras:**
   - Na listagem de "Letras A Conferir" (`letrasconfsepar.php`), foi adicionado um campo superior de `autofocus` para ler o QR Code associado ao lote de quebra. 
   - Ao bipar o QR, o backend consome a nova Action `BuscaLotePorQrCode` que cruza os dados, identifica o "Lote" e "Quebra" pertinentes e redireciona (auto-inicia) para a conferência correspondente, pulando a necessidade de "caçar" manualmente o lote na lista.
3. **Inclusão do Número da Quebra (`nroquebra`):**
   - A requisição principal do fluxo de encerramento (`FinalizaLote`) agora envia a variável do número da quebra (`nroquebra`) e aciona a procedure correta (`proc_finaliza_lotequebra`), em conformidade com o BD atualizado.
4. **Melhorias de Visualização e Display Lote/Quebra:**
   - A listagem de quebras/lotes passa a mostrar dois blocos nítidos de identificação geométrica simétrica. Esquerda para exibir o número do `LOTE` em fonte azul, e Direita para o número da `QUEBRA` em fonte ciano, permitindo identificação rápida da estrutura.
   - No topo da tela de conferência (`conferirconfsepar.php`), as indicações dinâmicas de "Carga, Lote e Quebra" foram transformadas em rótulos horizontais (badges solid) estendidos para visibilidade clara.
   - O card analítico central da conferência, que contém o GTIN, DUN, Descrição do Produto, Qtd de caixas e Peso lido, que estava oculto, voltou a ser ativado e posto em evidência na tela.

### Atualização das Procedures de Início e Consulta de Lote/Quebra (05/03/2026)
Adequação do sistema às novas definições de integração no banco (PL/SQL) desenvolvidas pelos DBAs, substituindo chamadas antigas para suportar nativamente a divisão de Lote e Quebra simultaneamente.

**Modificações Realizadas:**
1. **Nova Procedure de Início `proc_inicia_lotequebra`:**
   - O processo de inicialização de lote (antiga `proc_inicia_lote`) foi substituído inteiramente por `proc_inicia_lotequebra`.
   - Agora, o App passa ativamente o parâmetro `$nroquebra` da interface até o Model, garantindo que o banco de dados saiba exatamente com qual quebra o usuário vai interagir, impedindo a mistura de caixas de lotes/quebras diferentes.
2. **Nova Function de Listagem `fn_listcargalotequebra`:**
   - A function de busca de status e resumo técnico da conferência (antiga `fn_listquebraconflote`, desativada) foi migrada para o uso generalizado de `fn_listcargalotequebra`.
   - Como a nova function retorna os dados da Carga completa, foi implementado um filtro nativo no Backend (`WHERE seqlote = :seqlote AND nroquebra = :nroquebra`) limitando os resultados ao lote/quebra atual na tela.
3. **Remoção Condicional do Resumo Técnico Visual:**
   - A pedido operacional, a faixa visual com o somatório de peso solicitado (`Peso Solic.`) e caixas solicitadas (`Cx / Solic.`) foi removida da tela de conferência.
   - Apenas a **Barra de Progresso da linha** e do quantitativo de leitura manteve-se ativa. E o JavaScript foi atualizado e mapeado (`QTDTOTAL / QTDCONF`) para refletir o status da nova function de forma imediata na inicialização do painel.
4. **Implementação da Lista de Produtos (Modal):**
   - Adicionado novo botão na "Bottom Action Bar" da conferência para exibir uma Lista de Produtos detalhada.
   - Integração da procedure `fn_listcargalotequebra_list` (`ListarProdutosLoteConfsepar`), que expõe os produtos unitários da carga e quebra, recebendo os mesmos parâmetros de carga, lote e quebra.
   - A interface categoriza os itens automaticamente em verde, amarelo ou vermelho, de acordo com o total de etiquetas lidas contra o exigido.
   - Exibição de comparativo entre `Qtd Pedida` (Peso) e `Qtd Conferida` (Peso).
5. **Controle de Acesso e Permissão à Lista de Produtos:**
   - Implementada a checagem da variável `INDPERMVISPROD` (retornada na finalização e verificação de lotes) na tela de conferência.
   - Se a quebra não estiver autorizada (`INDPERMVISPROD = 'S'`), um modal de segurança com cadeado (Auth) intercepta o acesso ao botão da lista.
   - Foi criado um fluxo interligando o PHP com a procedure `proc_libera_vis_prod`, que valida usuário (`megag_pkg_seguranca.fn_validaususenha`) e sua permissão específica de controle (`FIM_LOTE_DIVERGENCIA_TOL`), e então libera permanentemente o acesso à lista para aquele lote e usuário na sessão atual.

### Refinamentos de UI/UX e Terminologia na Conferência (06/03/2026)
Melhorias aplicadas na interface principal de conferência (`conferirconfsepar.php`) e no menu.

**Modificações Realizadas:**
1. **Nova Confirmação de Finalização de Quebra (Modal):**
   - Substituição do alerta nativo e intrusivo do navegador (`confirm()`) por um Modal customizado do Bootstrap, contendo design limpo, ícones e ações de confirmação/cancelamento mais evidentes.
2. **Atualização de Nomenclatura Padrão:**
   - Troca de "Lote" por "Quebra" nos botões e mensagens de confirmação da tela, garantindo alinhamento com a estrutura do ERP Consinco que lida com separação de pesos via quebras.
3. **Lupa de Pesquisa no campo GS1:**
   - Adicionado um botão de "Lupa" acoplado ao input de `Etiqueta fornecedor (GS1-128)` permitindo submissão do código manualmente para coletores ou dispositivos que não enviam a tecla "Enter" automaticamente.
4. **Foco Síncrono no Limpar Tela:**
   - Ajuste na função `confsepar_limparTudo()` removendo delay desnecessário para devolver o ponteiro do cursor instantaneamente ao campo "Etiqueta cliente", agilizando a bipagem continuada pelo operador.
5. **Remoção de Relatórios do Menu:**
   - O botão do módulo "Relatórios" foi removido da tela inicial (`menu.php`) a pedido, simplificando o escopo do app para a operação.

---

<div align="center">
  <b>App Conferência V3</b> - MegaG<br>
  Desenvolvido para modernizar e erradicar perdas operacionais em conferência de perecíveis e transporte.
  <br><br>
  Desenvolvido por: <b>Felipe Fernando Gonçalves</b> - Dev Full Stack
</div>
