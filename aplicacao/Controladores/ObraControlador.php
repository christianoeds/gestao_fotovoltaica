<?php

/**
 * Controlador das obras (tabela "obra").
 *
 * URL: index.php?pagina=obras&acao=...
 *   Dados do contrato (UC02, "Manter obras"):
 *     index           → lista as obras
 *     criar           → mostra o formulário para cadastrar uma obra nova
 *     salvar          → recebe o formulário (POST) e grava a obra nova
 *     editar          → mostra o formulário preenchido com uma obra existente (&id=...)
 *     atualizar       → recebe o formulário de edição (POST) e grava as alterações (&id=...)
 *     excluir         → exclui a obra e os equipamentos dela (POST, &id=...)
 *   Detalhes (UC10, "Consultar detalhes da obra"):
 *     detalhes        → mostra tudo sobre uma obra e os atalhos para o andamento (&id=...)
 *   Andamento (UC08, "Registrar andamento da obra"):
 *     andamento       → mostra as datas de protocolo, aprovação e conclusão (&id=...)
 *     salvarAndamento → recebe essas datas (POST), grava e volta para os detalhes (&id=...)
 *   Equipamentos da obra (UC09, "Registrar equipamentos da obra"):
 *     equipamentos         → lista os equipamentos da obra e o formulário para adicionar (&id=...);
 *                            com &equipamento=..., o formulário edita esse item
 *     adicionarEquipamento → recebe o formulário (POST) e registra o equipamento na obra (&id=...)
 *     atualizarEquipamento → muda a quantidade e o valor de um item (POST, &id=...&equipamento=...)
 *     removerEquipamento   → tira o equipamento da obra (POST, &id=...&equipamento=...)
 *
 * Como nos equipamentos, o formulário é lido como texto (lerCampos), conferido
 * (validar) e só então transformado no formato do banco (converter).
 *
 * Datas: o <input type="date"> do navegador mostra a data como DD/MM/AAAA, mas
 * envia no formato do banco (AAAA-MM-DD). Por isso as datas chegam prontas para
 * gravar; só é preciso conferir se são datas de verdade e se a ordem respeita a RN06.
 */
class ObraControlador extends Controlador
{
    /**
     * Mensagens para os CHECKs das tabelas obra e obra_equipamento (erro 4025),
     * pelo nome da restrição. As validações conferem tudo antes; estas mensagens
     * são a última barreira.
     */
    private const MENSAGENS_CHECK = [
        'ck_obra_tipo_ligacao'           => 'Selecione um tipo de ligação válido.',
        'ck_obra_valor'                  => 'O valor do contrato deve ser maior que zero.',
        'ck_obra_prevista'               => 'A data prevista não pode ser anterior à data do contrato.',
        'ck_obra_protocolo'              => 'A data de protocolo não pode ser anterior à data do contrato.',
        'ck_obra_conclusao'              => 'A data de conclusão não pode ser anterior à data do contrato.',
        'ck_obra_aprovacao'              => 'A data de aprovação não pode ser anterior à data de protocolo.',
        'ck_obra_aprovacao_protocolo'    => 'A data de aprovação só pode ser informada junto com a data de protocolo.',
        'ck_obra_equipamento_quantidade' => 'A quantidade deve ser maior que zero.',
        'ck_obra_equipamento_valor'      => 'O valor unitário deve ser maior que zero.',
    ];

    /**
     * Mensagens para as chaves estrangeiras das tabelas obra e obra_equipamento
     * (erro 1452), pelo nome da restrição.
     */
    private const MENSAGENS_CHAVE = [
        'fk_obra_cliente'                 => 'O cliente escolhido não existe mais. Selecione outro.',
        'fk_obra_engenheiro'              => 'O engenheiro escolhido não existe mais. Selecione outro.',
        'fk_obra_concessionaria'          => 'A concessionária escolhida não existe mais. Selecione outra.',
        'fk_obra_cidade'                  => 'A cidade escolhida não existe mais. Selecione outra.',
        'fk_obra_equipamento_obra'        => 'A obra não existe mais.',
        'fk_obra_equipamento_equipamento' => 'O equipamento escolhido não existe mais no catálogo. Selecione outro.',
    ];

    // =========================================================================
    // Dados do contrato (UC02)
    // =========================================================================

    /**
     * Lista as obras, com filtro opcional pelo cliente, engenheiro, cidade ou número da UC.
     * URL: index.php?pagina=obras&busca=formiga
     */
    public function index(): void
    {
        // is_string: ignora o que não for texto (ex.: busca[]=x).
        $busca = is_string($_GET['busca'] ?? null) ? trim($_GET['busca']) : '';

        $this->renderizar('obras/index', [
            'titulo' => 'Obras',
            'obras'  => Obra::listar($busca),
            'busca'  => $busca,
        ]);
    }

    /**
     * Mostra o formulário vazio para cadastrar uma obra nova.
     * O formulário envia os dados para a ação "salvar".
     */
    public function criar(): void
    {
        $this->renderizarFormulario('Nova obra', [], null);
    }

    /**
     * Recebe o formulário de obra nova e grava no banco.
     *
     * Deu certo: volta para a listagem.
     * Deu erro: mostra o formulário de novo, com a mensagem e o que foi digitado.
     */
    public function salvar(): void
    {
        // Só aceita o envio do formulário (POST). Quem abrir pela URL vai para o formulário.
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirecionar('index.php?pagina=obras&acao=criar');
        }

        // 1. Lê os campos como texto (é o que volta para o formulário se der erro).
        $campos = $this->lerCampos();

        // 2. Valida (a mesma regra vale para o atualizar).
        $erro = $this->validar($campos);

        // 3. Sem erro de validação: converte e tenta gravar.
        if ($erro === null) {
            try {
                $id = Obra::inserir($this->converter($campos));
                $this->definirMensagem("Obra nº $id cadastrada com sucesso.");
                $this->redirecionar('index.php?pagina=obras');
            } catch (mysqli_sql_exception $e) {
                $erro = $this->mensagemErroGravacao($e);
            }
        }

        // 4. Teve erro: mostra o formulário de novo, com o que o usuário digitou.
        $this->renderizarFormulario('Nova obra', $campos, $erro);
    }

    /**
     * Mostra o formulário preenchido com os dados de uma obra existente.
     * URL: index.php?pagina=obras&acao=editar&id=3
     *
     * Como a obra tem 'id', o formulário envia para a ação "atualizar".
     */
    public function editar(): void
    {
        $obra = $this->buscarObraOuVoltar();

        // O banco devolve o valor com ponto ("34500.00"); no formulário ele aparece
        // no formato brasileiro ("34.500,00"), o mesmo que o usuário vai digitar.
        // As datas não mudam: o <input type="date"> recebe o formato do banco.
        $obra['valorContrato'] = Formato::valor($obra['valorContrato']);

        $this->renderizarFormulario('Editar obra nº ' . $obra['id'], $obra, null);
    }

    /**
     * Recebe o formulário de edição e grava as alterações do contrato da obra.
     * URL: index.php?pagina=obras&acao=atualizar&id=3 (POST)
     *
     * O andamento (protocolo, aprovação e conclusão) não muda aqui: tem tela própria.
     */
    public function atualizar(): void
    {
        // O id vem na URL do formulário (action="...&acao=atualizar&id=3").
        $id = (int) ($_GET['id'] ?? 0);

        // Só aceita o envio do formulário (POST). Quem abrir pela URL vai para a edição.
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirecionar("index.php?pagina=obras&acao=editar&id=$id");
        }

        // A obra precisa existir; e as datas do andamento dela entram na validação.
        $obraAtual = $this->buscarObraOuVoltar();

        // 1. Lê os campos como texto (igual ao salvar).
        $campos = $this->lerCampos();

        // 2. Valida com as mesmas regras do cadastro e, além delas, confere se a
        //    nova data do contrato não passa das datas do andamento já gravadas (RN06).
        $erro = $this->validar($campos) ?? $this->validarContratoComAndamento($campos, $obraAtual);

        // 3. Sem erro de validação: converte e tenta gravar.
        if ($erro === null) {
            try {
                Obra::atualizar($id, $this->converter($campos));
                $this->definirMensagem("Obra nº $id atualizada com sucesso.");
                $this->redirecionar('index.php?pagina=obras');
            } catch (mysqli_sql_exception $e) {
                $erro = $this->mensagemErroGravacao($e);
            }
        }

        // 4. Teve erro: formulário de novo. O 'id' faz o formulário continuar
        // enviando para "atualizar" (sem ele, viraria um cadastro novo).
        $campos['id'] = $id;
        $this->renderizarFormulario("Editar obra nº $id", $campos, $erro);
    }

    /**
     * Exclui uma obra e volta para a listagem com o aviso do resultado.
     * URL: index.php?pagina=obras&acao=excluir&id=3 (POST)
     *
     * Os equipamentos registrados na obra são excluídos junto, pelo próprio banco
     * (ON DELETE CASCADE, RN03). Nenhuma tabela impede excluir uma obra (não há 1451).
     */
    public function excluir(): void
    {
        // Excluir altera dados: só por POST (um botão de formulário), nunca por um link.
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirecionar('index.php?pagina=obras');
        }

        $obra = $this->buscarObraOuVoltar();

        Obra::excluir((int) $obra['id']);

        $this->definirMensagem(
            "Obra nº {$obra['id']} ({$obra['cliente']}) excluída com sucesso, junto com os equipamentos registrados nela."
        );
        $this->redirecionar('index.php?pagina=obras');
    }

    // =========================================================================
    // Detalhes (UC10)
    // =========================================================================

    /**
     * Mostra os detalhes de uma obra: o contrato, o local, o cliente, o engenheiro,
     * a concessionária, o andamento e a potência da usina em kWp (RN08).
     * URL: index.php?pagina=obras&acao=detalhes&id=3
     *
     * Só consulta (não grava nada). É daqui que saem os atalhos para o
     * andamento (UC08) e, depois, para os equipamentos da obra (UC09).
     */
    public function detalhes(): void
    {
        $obra = $this->buscarObraOuVoltar();

        // O Obra::buscar() já traz os nomes, a sigla da concessionária e os valores
        // calculados (kWp, dias de homologação, atraso). Para os detalhes, a tela
        // também mostra os contatos do cliente e do engenheiro e o nome completo
        // da concessionária: cada um vem do buscar() do próprio modelo, pelo id
        // que está na obra (as chaves estrangeiras).
        //
        // As chaves estrangeiras são RESTRICT: enquanto a obra existir, o cliente,
        // o engenheiro e a concessionária dela não podem ser excluídos. Por isso
        // os três buscar() sempre encontram o registro.
        $this->renderizar('obras/detalhes', [
            'titulo'         => 'Obra nº ' . $obra['id'],
            'obra'           => $obra,
            'cliente'        => Cliente::buscar((int) $obra['cliente_id']),
            'engenheiro'     => Engenheiro::buscar((int) $obra['engenheiro_id']),
            'concessionaria' => Concessionaria::buscar((int) $obra['concessionaria_id']),
        ]);
    }

    // =========================================================================
    // Andamento (UC08)
    // =========================================================================

    /**
     * Mostra o formulário do andamento da obra: datas de protocolo, aprovação e conclusão.
     * URL: index.php?pagina=obras&acao=andamento&id=3
     *
     * A visão recebe a obra inteira, para mostrar a data do contrato, a data
     * prevista e o aviso de obra atrasada (RN11, a chave 'atrasada' do modelo).
     */
    public function andamento(): void
    {
        $obra = $this->buscarObraOuVoltar();

        $this->renderizarAndamento($obra, $obra, null);
    }

    /**
     * Recebe as datas do andamento e grava.
     * URL: index.php?pagina=obras&acao=salvarAndamento&id=3 (POST)
     *
     * Deu certo: volta para os detalhes da obra (UC08 começa e termina neles), com
     * o aviso (e, se a homologação foi aprovada, quantos dias ela levou, RN09).
     * Deu erro: mostra o formulário de novo, com a mensagem e as datas digitadas.
     */
    public function salvarAndamento(): void
    {
        $id = (int) ($_GET['id'] ?? 0);

        // Só aceita o envio do formulário (POST). Quem abrir pela URL vai para o andamento.
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirecionar("index.php?pagina=obras&acao=andamento&id=$id");
        }

        $obra = $this->buscarObraOuVoltar();

        // 1. Lê as três datas como texto ('' = ainda não aconteceu).
        $datas = $this->lerTextos(['dataProtocolo', 'dataAprovacao', 'dataConclusao']);

        // 2. Valida o formato e a ordem das datas (RN06).
        $erro = $this->validarAndamento($datas, $obra);

        // 3. Sem erro de validação: tenta gravar. Data vazia vira null (NULL no banco).
        if ($erro === null) {
            $protocolo = $datas['dataProtocolo'] === '' ? null : $datas['dataProtocolo'];
            $aprovacao = $datas['dataAprovacao'] === '' ? null : $datas['dataAprovacao'];
            $conclusao = $datas['dataConclusao'] === '' ? null : $datas['dataConclusao'];

            try {
                Obra::registrarAndamento($id, $protocolo, $aprovacao, $conclusao);

                $mensagem = "Andamento da obra nº $id gravado com sucesso.";

                // RN09: tempo de homologação = dias entre o protocolo e a aprovação.
                // O modelo já calcula isso (diasHomologacao); busca de novo para ler o valor gravado.
                $dias = Obra::buscar($id)['diasHomologacao'];

                if ($dias !== null) {
                    $mensagem .= " A homologação levou $dias dia(s).";
                }

                $this->definirMensagem($mensagem);
                $this->redirecionar("index.php?pagina=obras&acao=detalhes&id=$id");
            } catch (mysqli_sql_exception $e) {
                $erro = $this->mensagemErroGravacao($e);
            }
        }

        // 4. Teve erro: formulário de novo, com as datas digitadas por cima das da obra.
        $this->renderizarAndamento($obra, $datas, $erro);
    }

    // =========================================================================
    // Equipamentos da obra (UC09)
    // =========================================================================

    /**
     * Mostra os equipamentos da obra e o formulário para adicionar um novo.
     * URL: index.php?pagina=obras&acao=equipamentos&id=12
     *
     * Com &equipamento=3, o formulário passa a EDITAR esse item (quantidade e
     * valor unitário). É o que o UC09 (E2) sugere quando o equipamento já está na obra.
     * URL: index.php?pagina=obras&acao=equipamentos&id=12&equipamento=3
     */
    public function equipamentos(): void
    {
        $obra = $this->buscarObraOuVoltar();

        // Sem &equipamento=: formulário de adicionar, vazio.
        $item   = null;
        $campos = [];

        // Com &equipamento=: formulário de edição, preenchido com o item.
        if (isset($_GET['equipamento'])) {
            $item = $this->buscarItemOuVoltar($obra);

            // O banco devolve o valor com ponto ("800.00"); no formulário, com vírgula ("800,00").
            $campos = [
                'quantidade'    => (string) $item['quantidade'],
                'valorUnitario' => Formato::valor($item['valorUnitario']),
            ];
        }

        $this->renderizarEquipamentos($obra, $item, $campos, null);
    }

    /**
     * Recebe o formulário de adicionar e registra o equipamento na obra.
     * URL: index.php?pagina=obras&acao=adicionarEquipamento&id=12 (POST)
     *
     * Deu certo: volta para a lista de equipamentos da obra (UC09, passo 6).
     * Deu erro: mostra a página de novo, com a mensagem e o que foi digitado.
     */
    public function adicionarEquipamento(): void
    {
        $id = (int) ($_GET['id'] ?? 0);

        // Só aceita o envio do formulário (POST). Quem abrir pela URL vai para a lista.
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirecionar("index.php?pagina=obras&acao=equipamentos&id=$id");
        }

        $obra = $this->buscarObraOuVoltar();

        // 1. Lê os campos como texto.
        $campos = $this->lerTextos(['equipamento_id', 'quantidade', 'valorUnitario']);

        // 2. Busca o equipamento escolhido no catálogo (null se não escolheu ou não existe).
        $equipamentoId = filter_var($campos['equipamento_id'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $equipamento   = $equipamentoId === false ? null : Equipamento::buscar($equipamentoId);

        // RN07: o valor unitário sugerido é o preço atual do catálogo. A tela já
        // preenche o campo ao escolher o equipamento; se mesmo assim ele vier vazio,
        // o preço do catálogo é usado aqui.
        if ($equipamento !== null && $campos['valorUnitario'] === '') {
            $campos['valorUnitario'] = Formato::valor($equipamento['precoAtual']);
        }

        // 3. Valida.
        $erro = $this->validarNovoItem($obra, $equipamento, $campos);

        // 4. Sem erro de validação: grava.
        if ($erro === null) {
            try {
                ObraEquipamento::inserir(
                    $id,
                    (int) $equipamento['id'],
                    (int) $campos['quantidade'],
                    Formato::lerValor($campos['valorUnitario'])
                );

                $this->definirMensagem($this->mensagemItem($equipamento, 'adicionado à obra', $id));
                $this->redirecionar("index.php?pagina=obras&acao=equipamentos&id=$id");
            } catch (mysqli_sql_exception $e) {
                // 1062: chave primária repetida. O validarNovoItem() já confere isso;
                // só chega aqui se o mesmo equipamento for adicionado em duas abas ao mesmo tempo.
                $erro = $e->getCode() === 1062
                    ? 'Este equipamento já está na obra. Para mudar a quantidade, use o botão Editar dele na lista.'
                    : $this->mensagemErroGravacao($e);
            }
        }

        // 5. Teve erro: página de novo, com o que foi digitado.
        $this->renderizarEquipamentos($obra, null, $campos, $erro);
    }

    /**
     * Recebe o formulário de edição e muda a quantidade e o valor unitário do item.
     * URL: index.php?pagina=obras&acao=atualizarEquipamento&id=12&equipamento=3 (POST)
     *
     * O equipamento do item não muda (ele faz parte da chave primária).
     */
    public function atualizarEquipamento(): void
    {
        $id            = (int) ($_GET['id'] ?? 0);
        $equipamentoId = (int) ($_GET['equipamento'] ?? 0);

        // Só aceita o envio do formulário (POST). Quem abrir pela URL vai para a edição.
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirecionar("index.php?pagina=obras&acao=equipamentos&id=$id&equipamento=$equipamentoId");
        }

        $obra = $this->buscarObraOuVoltar();
        $item = $this->buscarItemOuVoltar($obra);

        $campos = $this->lerTextos(['quantidade', 'valorUnitario']);
        $erro   = $this->validarQuantidadeEValor($campos);

        if ($erro === null) {
            try {
                ObraEquipamento::atualizar(
                    $id,
                    $equipamentoId,
                    (int) $campos['quantidade'],
                    Formato::lerValor($campos['valorUnitario'])
                );

                $this->definirMensagem($this->mensagemItem($item, 'atualizado', $id));
                $this->redirecionar("index.php?pagina=obras&acao=equipamentos&id=$id");
            } catch (mysqli_sql_exception $e) {
                $erro = $this->mensagemErroGravacao($e);
            }
        }

        // Teve erro: o formulário de edição de novo, com o que foi digitado.
        $this->renderizarEquipamentos($obra, $item, $campos, $erro);
    }

    /**
     * Tira um equipamento da obra (UC09, A1). O equipamento continua no catálogo.
     * URL: index.php?pagina=obras&acao=removerEquipamento&id=12&equipamento=3 (POST)
     */
    public function removerEquipamento(): void
    {
        $id = (int) ($_GET['id'] ?? 0);

        // Remover altera dados: só por POST (um botão de formulário), nunca por um link.
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirecionar("index.php?pagina=obras&acao=equipamentos&id=$id");
        }

        $obra = $this->buscarObraOuVoltar();
        $item = $this->buscarItemOuVoltar($obra);

        ObraEquipamento::remover($id, (int) $item['equipamento_id']);

        $this->definirMensagem($this->mensagemItem($item, 'removido da obra', $id));
        $this->redirecionar("index.php?pagina=obras&acao=equipamentos&id=$id");
    }

    // =========================================================================
    // Funções de apoio (private: só esta classe usa)
    // =========================================================================

    /**
     * Busca a obra do id da URL. Se não existir, avisa e volta para a listagem.
     *
     * Usada em todas as ações que recebem &id=...: editar, atualizar, excluir,
     * detalhes, andamento, salvarAndamento e as dos equipamentos.
     *
     * @return array a obra (chaves do Obra::buscar())
     */
    private function buscarObraOuVoltar(): array
    {
        // (int): o id vem da URL como texto; vira número ("abc" ou ausente vira 0).
        $obra = Obra::buscar((int) ($_GET['id'] ?? 0));

        // Id que não existe (link antigo, obra excluída, URL digitada à mão).
        // O redirecionar() encerra a execução (exit), então o "return" abaixo só
        // acontece quando a obra existe.
        if ($obra === null) {
            $this->definirMensagem('Obra não encontrada.', 'erro');
            $this->redirecionar('index.php?pagina=obras');
        }

        return $obra;
    }

    /**
     * Mostra o formulário de obra, sempre com as listas dos quatro <select>.
     *
     * @param string      $titulo título da página
     * @param array       $obra   valores dos campos (vazio ao cadastrar)
     * @param string|null $erro   mensagem de erro, ou null
     */
    private function renderizarFormulario(string $titulo, array $obra, ?string $erro): void
    {
        $this->renderizar('obras/formulario', [
            'titulo'          => $titulo,
            'obra'            => $obra,
            'clientes'        => Cliente::listar(),
            'engenheiros'     => Engenheiro::listar(),
            'concessionarias' => Concessionaria::listar(),
            'cidades'         => Cidade::listar(),
            'erro'            => $erro,
        ]);
    }

    /**
     * Busca o item (equipamento &equipamento=... na obra). Se o equipamento não
     * estiver na obra, avisa e volta para a lista de equipamentos dela.
     *
     * Usada no equipamentos (edição), atualizarEquipamento e removerEquipamento.
     *
     * @param array $obra a obra, já encontrada pelo buscarObraOuVoltar()
     * @return array o item (chaves do ObraEquipamento::buscar())
     */
    private function buscarItemOuVoltar(array $obra): array
    {
        $item = ObraEquipamento::buscar((int) $obra['id'], (int) ($_GET['equipamento'] ?? 0));

        if ($item === null) {
            $this->definirMensagem('Este equipamento não está registrado na obra.', 'erro');
            $this->redirecionar('index.php?pagina=obras&acao=equipamentos&id=' . (int) $obra['id']);
        }

        return $item;
    }

    /**
     * Mostra a página dos equipamentos da obra: a lista e o formulário.
     *
     * @param array       $obra   a obra (para o título, o kWp e os links)
     * @param array|null  $item   o item que está sendo editado, ou null (formulário de adicionar)
     * @param array       $campos valores dos campos do formulário ('equipamento_id',
     *                            'quantidade' e 'valorUnitario'); vazio = formulário vazio
     * @param string|null $erro   mensagem de erro, ou null
     */
    private function renderizarEquipamentos(array $obra, ?array $item, array $campos, ?string $erro): void
    {
        $this->renderizar('obras/equipamentos', [
            'titulo'       => 'Equipamentos da obra nº ' . $obra['id'],
            // Busca a obra de novo: o kWp pode ter mudado desde que ela foi lida.
            'obra'         => Obra::buscar((int) $obra['id']),
            'itens'        => ObraEquipamento::listarDaObra((int) $obra['id']),
            // O catálogo inteiro, para o <select> (com o preço atual, para a sugestão da RN07).
            'equipamentos' => Equipamento::listar(),
            'item'         => $item,
            'campos'       => [
                'equipamento_id' => $campos['equipamento_id'] ?? '',
                'quantidade'     => $campos['quantidade'] ?? '',
                'valorUnitario'  => $campos['valorUnitario'] ?? '',
            ],
            'erro'         => $erro,
        ]);
    }

    /**
     * Mostra o formulário do andamento.
     *
     * @param array       $obra  a obra como está no banco (contrato, prevista, atrasada...)
     * @param array       $datas valores dos três campos de data (os do banco, ou os digitados)
     * @param string|null $erro  mensagem de erro, ou null
     */
    private function renderizarAndamento(array $obra, array $datas, ?string $erro): void
    {
        $this->renderizar('obras/andamento', [
            'titulo' => 'Andamento da obra nº ' . $obra['id'],
            'obra'   => $obra,
            'datas'  => [
                'dataProtocolo' => $datas['dataProtocolo'] ?? '',
                'dataAprovacao' => $datas['dataAprovacao'] ?? '',
                'dataConclusao' => $datas['dataConclusao'] ?? '',
            ],
            'erro'   => $erro,
        ]);
    }

    /**
     * Lê os campos do contrato.
     *
     * As chaves são os nomes das colunas, as mesmas que o Obra::buscar() devolve.
     *
     * @return array textos com as 12 chaves do contrato
     */
    private function lerCampos(): array
    {
        return $this->lerTextos([
            'cliente_id', 'engenheiro_id', 'concessionaria_id', 'cidade_id',
            'numeroUc', 'logradouro', 'numero', 'bairro', 'tipoLigacao',
            'dataContrato', 'valorContrato', 'dataPrevista',
        ]);
    }

    /**
     * Confere os campos do contrato (usado no salvar e no atualizar).
     *
     * As regras repetem as da tabela (chaves estrangeiras, tamanhos das colunas
     * e os CHECKs da RN04, RN05 e RN06), para o usuário receber uma mensagem clara.
     *
     * @param array $campos os textos devolvidos por lerCampos()
     * @return string|null a mensagem do primeiro problema encontrado, ou null se estiver tudo certo
     */
    private function validar(array $campos): ?string
    {
        // --- As quatro escolhas (chaves estrangeiras): precisam existir no banco ---
        if (!$this->existe($campos['cliente_id'], [Cliente::class, 'buscar'])) {
            return 'Selecione um cliente.';
        }

        if (!$this->existe($campos['engenheiro_id'], [Engenheiro::class, 'buscar'])) {
            return 'Selecione o engenheiro responsável.';
        }

        if (!$this->existe($campos['concessionaria_id'], [Concessionaria::class, 'buscar'])) {
            return 'Selecione a concessionária.';
        }

        // --- Unidade consumidora e tipo de ligação ---
        if ($campos['numeroUc'] === '') {
            return 'Informe o número da unidade consumidora (UC).';
        }

        // mb_strlen conta letras. Os limites são os tamanhos das colunas.
        if (mb_strlen($campos['numeroUc']) > 20) {
            return 'O número da UC pode ter no máximo 20 caracteres.';
        }

        // RN04: um dos valores de TIPOS_LIGACAO (o CHECK ck_obra_tipo_ligacao).
        if (!array_key_exists($campos['tipoLigacao'], Obra::TIPOS_LIGACAO)) {
            return 'Selecione o tipo de ligação.';
        }

        // --- Endereço do local da instalação ---
        if ($campos['logradouro'] === '') {
            return 'Informe o logradouro (rua, avenida, rodovia...).';
        }

        if (mb_strlen($campos['logradouro']) > 100) {
            return 'O logradouro pode ter no máximo 100 caracteres.';
        }

        // O número é texto: aceita "S/N", "120-A" ou "Km 12".
        if ($campos['numero'] === '') {
            return 'Informe o número do endereço (ou S/N).';
        }

        if (mb_strlen($campos['numero']) > 10) {
            return 'O número pode ter no máximo 10 caracteres.';
        }

        if ($campos['bairro'] === '') {
            return 'Informe o bairro ou a região.';
        }

        if (mb_strlen($campos['bairro']) > 60) {
            return 'O bairro pode ter no máximo 60 caracteres.';
        }

        if (!$this->existe($campos['cidade_id'], [Cidade::class, 'buscar'])) {
            return 'Selecione a cidade do local da instalação.';
        }

        // --- Contrato ---
        if (!$this->dataValida($campos['dataContrato'])) {
            return 'Informe a data do contrato.';
        }

        if ($campos['valorContrato'] === '') {
            return 'Informe o valor do contrato.';
        }

        // Formato::lerValor: "34.500,00" → "34500.00", ou null se não for um valor.
        $valor = Formato::lerValor($campos['valorContrato']);

        if ($valor === null) {
            return 'Valor do contrato inválido. Use o formato 34.500,00.';
        }

        // RN05: CHECK valorContrato > 0.
        if ((float) $valor <= 0) {
            return 'O valor do contrato deve ser maior que zero.';
        }

        // DECIMAL(12,2): 12 dígitos ao todo, 2 depois da vírgula, então no máximo 10 antes.
        if (strlen(explode('.', $valor)[0]) > 10) {
            return 'O valor do contrato pode ter no máximo 10 dígitos antes da vírgula.';
        }

        if (!$this->dataValida($campos['dataPrevista'])) {
            return 'Informe a data prevista de conclusão.';
        }

        // RN06: a data prevista não pode ser anterior ao contrato.
        // Datas no formato AAAA-MM-DD podem ser comparadas como texto: "2026-06-01" < "2026-09-30".
        if ($campos['dataPrevista'] < $campos['dataContrato']) {
            return 'A data prevista não pode ser anterior à data do contrato.';
        }

        return null;
    }

    /**
     * Ao editar, a data do contrato também não pode passar das datas do andamento
     * que já foram gravadas (RN06: protocolo e conclusão não vêm antes do contrato).
     *
     * @param array $campos    os textos do formulário, já aprovados no validar()
     * @param array $obraAtual a obra como está no banco
     * @return string|null a mensagem do problema, ou null se estiver certo
     */
    private function validarContratoComAndamento(array $campos, array $obraAtual): ?string
    {
        $andamento = [
            'dataProtocolo' => 'de protocolo',
            'dataConclusao' => 'de conclusão',
        ];

        foreach ($andamento as $coluna => $nome) {
            if ($obraAtual[$coluna] !== null && $obraAtual[$coluna] < $campos['dataContrato']) {
                return 'A data do contrato não pode ser posterior à data ' . $nome
                    . ' já registrada no andamento (' . Formato::data($obraAtual[$coluna]) . ').';
            }
        }

        return null;
    }

    /**
     * Confere as datas do andamento (RN06). Datas vazias são aceitas: ainda não aconteceram.
     *
     * @param array $datas as três datas como texto ('' = vazia)
     * @param array $obra  a obra como está no banco (para a data do contrato)
     * @return string|null a mensagem do primeiro problema encontrado, ou null se estiver tudo certo
     */
    private function validarAndamento(array $datas, array $obra): ?string
    {
        $nomes = [
            'dataProtocolo' => 'de protocolo',
            'dataAprovacao' => 'de aprovação',
            'dataConclusao' => 'de conclusão',
        ];

        // date('Y-m-d'): a data de hoje, no mesmo formato das outras.
        $hoje = date('Y-m-d');

        foreach ($nomes as $campo => $nome) {
            if ($datas[$campo] === '') {
                continue;
            }

            if (!$this->dataValida($datas[$campo])) {
                return "Data $nome inválida.";
            }

            // O andamento registra o que JÁ aconteceu (UC08, passo 3).
            if ($datas[$campo] > $hoje) {
                return "A data $nome não pode ser no futuro.";
            }
        }

        // RN06: protocolo e conclusão não podem ser anteriores ao contrato.
        foreach (['dataProtocolo', 'dataConclusao'] as $campo) {
            if ($datas[$campo] !== '' && $datas[$campo] < $obra['dataContrato']) {
                return "A data {$nomes[$campo]} não pode ser anterior à data do contrato ("
                    . Formato::data($obra['dataContrato']) . ').';
            }
        }

        // RN06: a aprovação só existe junto com o protocolo...
        if ($datas['dataAprovacao'] !== '' && $datas['dataProtocolo'] === '') {
            return 'A data de aprovação só pode ser informada junto com a data de protocolo.';
        }

        // ...e não pode ser anterior a ele.
        if ($datas['dataAprovacao'] !== '' && $datas['dataAprovacao'] < $datas['dataProtocolo']) {
            return 'A data de aprovação não pode ser anterior à data de protocolo.';
        }

        return null;
    }

    /**
     * Confere um equipamento novo na obra: se foi escolhido, se ainda não está
     * na obra (UC09, E2) e se a quantidade e o valor estão certos.
     *
     * @param array      $obra        a obra
     * @param array|null $equipamento o equipamento escolhido (Equipamento::buscar()), ou null
     * @param array      $campos      os textos do formulário
     * @return string|null a mensagem do primeiro problema encontrado, ou null se estiver tudo certo
     */
    private function validarNovoItem(array $obra, ?array $equipamento, array $campos): ?string
    {
        if ($equipamento === null) {
            return 'Selecione um equipamento.';
        }

        // UC09, E2: o mesmo equipamento não pode entrar duas vezes na obra (chave primária).
        // Em vez de só recusar, a mensagem diz quantos já existem e sugere editar.
        $existente = ObraEquipamento::buscar((int) $obra['id'], (int) $equipamento['id']);

        if ($existente !== null) {
            return 'Este equipamento já está na obra (' . (int) $existente['quantidade'] . ' unidade(s)).'
                . ' Para mudar a quantidade, use o botão Editar dele na lista.';
        }

        return $this->validarQuantidadeEValor($campos);
    }

    /**
     * Confere a quantidade e o valor unitário de um item (ao adicionar e ao editar).
     *
     * @param array $campos os textos 'quantidade' e 'valorUnitario'
     * @return string|null a mensagem do problema, ou null se estiver certo
     */
    private function validarQuantidadeEValor(array $campos): ?string
    {
        if ($campos['quantidade'] === '') {
            return 'Informe a quantidade.';
        }

        // RN05: inteiro maior que zero (CHECK quantidade > 0).
        // max_range: o maior número que cabe numa coluna INT.
        $quantidade = filter_var($campos['quantidade'], FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1, 'max_range' => 2147483647],
        ]);

        if ($quantidade === false) {
            return 'A quantidade deve ser um número inteiro maior que zero.';
        }

        if ($campos['valorUnitario'] === '') {
            return 'Informe o valor unitário.';
        }

        // Formato::lerValor: "1.234,56" → "1234.56", ou null se não for um valor.
        $valor = Formato::lerValor($campos['valorUnitario']);

        if ($valor === null) {
            return 'Valor unitário inválido. Use o formato 1.234,56.';
        }

        // RN05: CHECK valorUnitario > 0.
        if ((float) $valor <= 0) {
            return 'O valor unitário deve ser maior que zero.';
        }

        // DECIMAL(10,2): 10 dígitos ao todo, 2 depois da vírgula, então no máximo 8 antes.
        if (strlen(explode('.', $valor)[0]) > 8) {
            return 'O valor unitário pode ter no máximo 8 dígitos antes da vírgula.';
        }

        return null;
    }

    /**
     * Monta a mensagem de sucesso de um item: "Módulo HiKu6 CS6W-550MS adicionado à obra."
     *
     * Se o item é um módulo, a potência da obra mudou (RN08): a mensagem já
     * diz a potência nova (UC09, pós-condição: "a potência é recalculada").
     *
     * @param array  $equipamento o equipamento ou o item (precisa de 'tipo' e 'modelo')
     * @param string $acao        o que aconteceu ('adicionado à obra', 'atualizado'...)
     * @param int    $obraId      id da obra
     * @return string a mensagem
     */
    private function mensagemItem(array $equipamento, string $acao, int $obraId): string
    {
        $tipo     = Equipamento::TIPOS[$equipamento['tipo']] ?? $equipamento['tipo'];
        $mensagem = "$tipo {$equipamento['modelo']} $acao.";

        if ($equipamento['tipo'] === 'modulo') {
            // Busca a obra de novo, DEPOIS de gravar, para ler o kWp já recalculado.
            $potencia  = Obra::buscar($obraId)['potenciaKwp'];
            $mensagem .= ' Potência da obra: ' . Formato::valor($potencia) . ' kWp.';
        }

        return $mensagem;
    }

    /**
     * Transforma os textos do contrato (já validados) nos tipos que o modelo espera.
     *
     * @param array $campos os textos devolvidos por lerCampos(), já aprovados no validar()
     * @return array as 12 chaves do contrato: os ids como int e o valor com ponto ('34500.00')
     */
    private function converter(array $campos): array
    {
        $dados = $campos;

        foreach (['cliente_id', 'engenheiro_id', 'concessionaria_id', 'cidade_id'] as $chave) {
            $dados[$chave] = (int) $campos[$chave];
        }

        $dados['valorContrato'] = Formato::lerValor($campos['valorContrato']);

        return $dados;
    }

    /**
     * Confere se o texto é um id (inteiro positivo) de um registro que existe.
     *
     * @param string   $texto  o id como veio do formulário
     * @param callable $buscar a função buscar() do modelo (ex.: [Cliente::class, 'buscar'])
     * @return bool true se o registro existe
     */
    private function existe(string $texto, callable $buscar): bool
    {
        $id = filter_var($texto, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

        // $buscar($id) chama, por exemplo, Cliente::buscar($id).
        return $id !== false && $buscar($id) !== null;
    }

    /**
     * Confere se o texto é uma data de verdade no formato AAAA-MM-DD.
     *
     * DateTime::createFromFormat lê o texto no formato pedido. Se a data não
     * existir ("2026-02-30"), ele "corrige" para outra (2 de março); por isso
     * a data lida é escrita de novo e comparada com o texto original.
     *
     * @param string $texto a data como veio do formulário
     * @return bool true se for uma data válida
     */
    private function dataValida(string $texto): bool
    {
        $data = DateTime::createFromFormat('Y-m-d', $texto);

        return $data !== false && $data->format('Y-m-d') === $texto;
    }

    /**
     * Traduz o erro do banco ao gravar para uma mensagem, pelo nome da restrição
     * que recusou (o banco põe o nome na mensagem do erro).
     *
     * @param mysqli_sql_exception $e o erro lançado pelo mysqli
     * @return string a mensagem para mostrar no formulário
     */
    private function mensagemErroGravacao(mysqli_sql_exception $e): string
    {
        // 4025 = um CHECK recusou; 1452 = uma chave estrangeira recusou.
        $mensagens = match ($e->getCode()) {
            4025    => self::MENSAGENS_CHECK,
            1452    => self::MENSAGENS_CHAVE,
            default => [],
        };

        foreach ($mensagens as $restricao => $mensagem) {
            // As crases (`) fazem parte do nome na mensagem: CONSTRAINT `ck_obra_valor`.
            // Com elas, "ck_obra_aprovacao" não confunde com "ck_obra_aprovacao_protocolo".
            if (str_contains($e->getMessage(), "`$restricao`")) {
                return $mensagem;
            }
        }

        // Qualquer outro erro do banco segue para a página de erro.
        throw $e;
    }
}
