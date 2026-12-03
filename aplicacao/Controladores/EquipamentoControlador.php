<?php

/**
 * Controlador dos equipamentos (CRUD da tabela "equipamento").
 *
 * URL: index.php?pagina=equipamentos&acao=...
 *   index     → lista os equipamentos
 *   criar     → mostra o formulário para cadastrar um equipamento novo
 *   salvar    → recebe o formulário (POST) e grava o equipamento novo
 *   editar    → mostra o formulário preenchido com um equipamento existente (&id=...)
 *   atualizar → recebe o formulário de edição (POST) e grava as alterações (&id=...)
 *   excluir   → exclui um equipamento (POST, &id=...)
 *
 * Diferente dos outros cadastros, o formulário daqui tem números (potência,
 * preço e garantia) e um campo ligado a outra tabela (o fabricante).
 * Por isso há três funções de apoio no fim da classe:
 *   lerCampos()  → lê o formulário como texto, do jeito que foi digitado;
 *   validar()    → confere os textos e devolve a mensagem do primeiro problema;
 *   converter()  → transforma os textos já validados nos tipos que o modelo espera.
 */
class EquipamentoControlador extends Controlador
{
    /**
     * Lista os equipamentos, com filtro opcional pelo modelo ou pelo fabricante.
     * URL: index.php?pagina=equipamentos&busca=trina
     */
    public function index(): void
    {
        // 1. Lê o texto da busca, que vem na URL (formulário GET).
        // is_string: ignora o que não for texto (ex.: busca[]=x).
        $busca = is_string($_GET['busca'] ?? null) ? trim($_GET['busca']) : '';

        // 2. Pede os dados ao modelo (busca vazia traz todos).
        $equipamentos = Equipamento::listar($busca);

        // 3. Entrega os dados para a visão mostrar.
        $this->renderizar('equipamentos/index', [
            'titulo'       => 'Equipamentos',
            'equipamentos' => $equipamentos,
            'busca'        => $busca,
        ]);
    }

    /**
     * Mostra o formulário vazio para cadastrar um equipamento novo.
     * O formulário envia os dados para a ação "salvar".
     */
    public function criar(): void
    {
        $this->renderizarFormulario('Novo equipamento', [], null);
    }

    /**
     * Recebe o formulário de equipamento novo e grava no banco.
     *
     * Deu certo: volta para a listagem.
     * Deu erro: mostra o formulário de novo, com a mensagem e o que foi digitado.
     */
    public function salvar(): void
    {
        // Só aceita o envio do formulário (POST). Quem abrir pela URL vai para o formulário.
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirecionar('index.php?pagina=equipamentos&acao=criar');
        }

        // 1. Lê os campos como texto (é o que volta para o formulário se der erro).
        $campos = $this->lerCampos();

        // 2. Valida (a mesma regra vale para o atualizar).
        $erro = $this->validar($campos);

        // 3. Sem erro de validação: converte os textos e tenta gravar.
        if ($erro === null) {
            $dados = $this->converter($campos);

            try {
                Equipamento::inserir(
                    $dados['fabricante_id'],
                    $dados['tipo'],
                    $dados['modelo'],
                    $dados['potenciaW'],
                    $dados['precoAtual'],
                    $dados['garantiaAnos']
                );
                $this->definirMensagem("Equipamento {$dados['modelo']} cadastrado com sucesso.");
                $this->redirecionar('index.php?pagina=equipamentos');
            } catch (mysqli_sql_exception $e) {
                $erro = $this->mensagemErroGravacao($e);
            }
        }

        // 4. Teve erro: mostra o formulário de novo, com o que o usuário digitou.
        $this->renderizarFormulario('Novo equipamento', $campos, $erro);
    }

    /**
     * Mostra o formulário preenchido com os dados de um equipamento existente.
     * URL: index.php?pagina=equipamentos&acao=editar&id=3
     *
     * Como o equipamento tem 'id', o formulário envia para a ação "atualizar".
     */
    public function editar(): void
    {
        // (int): o id vem da URL como texto; vira número ("abc" ou ausente vira 0).
        $id = (int) ($_GET['id'] ?? 0);

        $equipamento = Equipamento::buscar($id);

        // Id que não existe (link antigo, equipamento excluído, URL digitada à mão).
        if ($equipamento === null) {
            $this->definirMensagem('Equipamento não encontrado.', 'erro');
            $this->redirecionar('index.php?pagina=equipamentos');
        }

        // O banco devolve o preço com ponto ("1234.50"); no formulário ele aparece
        // no formato brasileiro ("1.234,50"), o mesmo que o usuário vai digitar.
        $equipamento['precoAtual'] = number_format((float) $equipamento['precoAtual'], 2, ',', '.');

        $this->renderizarFormulario('Editar equipamento', $equipamento, null);
    }

    /**
     * Recebe o formulário de edição e grava as alterações do equipamento.
     * URL: index.php?pagina=equipamentos&acao=atualizar&id=3 (POST)
     *
     * Deu certo: volta para a listagem com o aviso.
     * Deu erro: mostra o formulário de novo, com a mensagem e o que foi digitado.
     */
    public function atualizar(): void
    {
        // O id vem na URL do formulário (action="...&acao=atualizar&id=3").
        $id = (int) ($_GET['id'] ?? 0);

        // Só aceita o envio do formulário (POST). Quem abrir pela URL vai para a edição.
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirecionar("index.php?pagina=equipamentos&acao=editar&id=$id");
        }

        // O equipamento precisa existir: o UPDATE de um id inexistente não dá erro,
        // só não muda nada, e o usuário veria um "atualizado" falso.
        if (Equipamento::buscar($id) === null) {
            $this->definirMensagem('Equipamento não encontrado.', 'erro');
            $this->redirecionar('index.php?pagina=equipamentos');
        }

        // 1. Lê os campos como texto (igual ao salvar).
        $campos = $this->lerCampos();

        // 2. Valida com as mesmas regras do cadastro.
        $erro = $this->validar($campos);

        // 3. Sem erro de validação: converte e tenta gravar.
        if ($erro === null) {
            $dados = $this->converter($campos);

            try {
                Equipamento::atualizar(
                    $id,
                    $dados['fabricante_id'],
                    $dados['tipo'],
                    $dados['modelo'],
                    $dados['potenciaW'],
                    $dados['precoAtual'],
                    $dados['garantiaAnos']
                );
                $this->definirMensagem("Equipamento {$dados['modelo']} atualizado com sucesso.");
                $this->redirecionar('index.php?pagina=equipamentos');
            } catch (mysqli_sql_exception $e) {
                $erro = $this->mensagemErroGravacao($e);
            }
        }

        // 4. Teve erro: formulário de novo. O 'id' faz o formulário continuar
        // enviando para "atualizar" (sem ele, viraria um cadastro novo).
        $campos['id'] = $id;
        $this->renderizarFormulario('Editar equipamento', $campos, $erro);
    }

    /**
     * Exclui um equipamento e volta para a listagem com o aviso do resultado.
     * URL: index.php?pagina=equipamentos&acao=excluir&id=3 (POST)
     *
     * Equipamento já usado em alguma obra não pode ser excluído (ON DELETE RESTRICT).
     */
    public function excluir(): void
    {
        $id = (int) ($_GET['id'] ?? 0);

        // Excluir altera dados: só por POST (um botão de formulário), nunca por um link.
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirecionar('index.php?pagina=equipamentos');
        }

        // Busca antes para avisar se não existir e para usar o modelo no aviso.
        $equipamento = Equipamento::buscar($id);

        if ($equipamento === null) {
            $this->definirMensagem('Equipamento não encontrado.', 'erro');
            $this->redirecionar('index.php?pagina=equipamentos');
        }

        $modelo = $equipamento['modelo'];

        try {
            Equipamento::excluir($id);
            $this->definirMensagem("Equipamento $modelo excluído com sucesso.");
        } catch (mysqli_sql_exception $e) {
            // 1451 = a chave estrangeira fk_obra_equipamento_equipamento recusou:
            // o equipamento já foi usado em alguma obra.
            // Qualquer outro erro do banco segue para a página de erro.
            if ($e->getCode() !== 1451) {
                throw $e;
            }
            $this->definirMensagem(
                "O equipamento $modelo não pode ser excluído porque já foi usado em obras.",
                'erro'
            );
        }

        // Nos dois casos (excluiu ou não), volta para a listagem, que mostra o aviso.
        $this->redirecionar('index.php?pagina=equipamentos');
    }

    // -------------------------------------------------------------------------
    // Funções de apoio (private: só esta classe usa)
    // -------------------------------------------------------------------------

    /**
     * Mostra o formulário de equipamento.
     *
     * Fica numa função porque o formulário sempre precisa da lista de fabricantes
     * (para o <select>), e ele é mostrado em quatro lugares: criar, salvar com
     * erro, editar e atualizar com erro.
     *
     * @param string      $titulo      título da página
     * @param array       $equipamento valores dos campos (vazio ao cadastrar)
     * @param string|null $erro        mensagem de erro, ou null
     */
    private function renderizarFormulario(string $titulo, array $equipamento, ?string $erro): void
    {
        $this->renderizar('equipamentos/formulario', [
            'titulo'      => $titulo,
            'equipamento' => $equipamento,
            'fabricantes' => Fabricante::listar(),
            'erro'        => $erro,
        ]);
    }

    /**
     * Lê os campos do formulário, como texto e sem os espaços das pontas.
     *
     * As chaves são os nomes das colunas, as mesmas que o buscar() devolve:
     * assim o formulário usa os mesmos nomes ao cadastrar, ao editar e ao voltar com erro.
     *
     * @return array textos com as chaves 'fabricante_id', 'tipo', 'modelo',
     *               'potenciaW', 'precoAtual' e 'garantiaAnos'
     */
    private function lerCampos(): array
    {
        $campos = [];

        foreach (['fabricante_id', 'tipo', 'modelo', 'potenciaW', 'precoAtual', 'garantiaAnos'] as $nome) {
            // is_string: ignora o que não for texto (ex.: alguém enviando modelo[]=x).
            $campos[$nome] = is_string($_POST[$nome] ?? null) ? trim($_POST[$nome]) : '';
        }

        return $campos;
    }

    /**
     * Confere os campos do formulário (usado no salvar e no atualizar).
     *
     * O formulário já limita os campos no navegador, mas isso pode ser burlado;
     * esta é a validação que vale. As regras repetem os CHECKs da tabela, para
     * o usuário receber uma mensagem clara em vez do erro do banco.
     *
     * @param array $campos os textos devolvidos por lerCampos()
     * @return string|null a mensagem do primeiro problema encontrado, ou null se estiver tudo certo
     */
    private function validar(array $campos): ?string
    {
        // filter_var com FILTER_VALIDATE_INT: devolve o número se o texto for um
        // inteiro dentro dos limites, ou false se não for ("12a", "1.5", "" etc.).
        $fabricanteId = filter_var($campos['fabricante_id'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

        // O fabricante precisa existir (é o que a chave estrangeira exige).
        if ($fabricanteId === false || Fabricante::buscar($fabricanteId) === null) {
            return 'Selecione um fabricante.';
        }

        // array_key_exists: o tipo precisa ser uma das chaves de TIPOS (o CHECK da coluna).
        if (!array_key_exists($campos['tipo'], Equipamento::TIPOS)) {
            return 'Selecione um tipo válido.';
        }

        if ($campos['modelo'] === '') {
            return 'Informe o modelo do equipamento.';
        }

        // mb_strlen conta letras. 100 é o tamanho da coluna.
        if (mb_strlen($campos['modelo']) > 100) {
            return 'O modelo pode ter no máximo 100 caracteres.';
        }

        // A potência é opcional (estrutura, string box e cabo não têm).
        // Se for informada, precisa ser um número inteiro maior que zero (CHECK potenciaW > 0).
        if ($campos['potenciaW'] !== ''
            && filter_var($campos['potenciaW'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) === false) {
            return 'A potência deve ser um número inteiro de watts, maior que zero (ou fique vazia).';
        }

        if ($campos['precoAtual'] === '') {
            return 'Informe o preço.';
        }

        $preco = $this->converterPreco($campos['precoAtual']);

        if ($preco === null) {
            return 'Preço inválido. Use o formato 1.234,56.';
        }

        // CHECK precoAtual > 0.
        if ((float) $preco <= 0) {
            return 'O preço deve ser maior que zero.';
        }

        // DECIMAL(10,2): 10 dígitos ao todo, 2 depois da vírgula, então no máximo 8 antes.
        if (strlen(explode('.', $preco)[0]) > 8) {
            return 'O preço pode ter no máximo 8 dígitos antes da vírgula.';
        }

        // CHECK garantiaAnos >= 0 (0 = sem garantia). O limite de 100 só evita erros de digitação.
        if (filter_var($campos['garantiaAnos'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 100]]) === false) {
            return 'Informe a garantia em anos (número inteiro de 0 a 100).';
        }

        return null;
    }

    /**
     * Transforma os textos (já validados) nos tipos que o modelo espera.
     *
     * @param array $campos os textos devolvidos por lerCampos(), já aprovados no validar()
     * @return array os mesmos campos, com fabricante_id e garantiaAnos como int,
     *               potenciaW como int ou null, e precoAtual como texto com ponto ('1234.56')
     */
    private function converter(array $campos): array
    {
        return [
            'fabricante_id' => (int) $campos['fabricante_id'],
            'tipo'          => $campos['tipo'],
            'modelo'        => $campos['modelo'],
            // Campo vazio vira null: o banco grava NULL ("não se aplica").
            'potenciaW'     => $campos['potenciaW'] === '' ? null : (int) $campos['potenciaW'],
            'precoAtual'    => $this->converterPreco($campos['precoAtual']),
            'garantiaAnos'  => (int) $campos['garantiaAnos'],
        ];
    }

    /**
     * Converte o preço digitado para o formato do banco (ponto decimal, sem milhar).
     *
     * Aceita:
     *   "850"        → "850"
     *   "1234,56"    → "1234.56"   (vírgula decimal, como no Brasil)
     *   "1.234,56"   → "1234.56"   (com ponto de milhar)
     *   "1234.56"    → "1234.56"   (ponto decimal, como vem do banco)
     *   "R$ 1.234,56"→ "1234.56"   (o "R$" e os espaços são ignorados)
     *
     * @param string $texto preço como foi digitado
     * @return string|null o preço com ponto decimal, ou null se o texto não for um preço
     */
    private function converterPreco(string $texto): ?string
    {
        // Tira o "R$" e os espaços que o usuário possa ter digitado.
        $texto = str_replace(['R$', ' '], '', $texto);

        // preg_match confere o texto contra um padrão (expressão regular):
        //   \d+ = um ou mais dígitos; \d{1,2} = um ou dois dígitos; (...)? = parte opcional.

        // Formato brasileiro: "1234,56" ou "1.234,56" (pontos separando os milhares).
        if (preg_match('/^\d+(,\d{1,2})?$/', $texto) || preg_match('/^\d{1,3}(\.\d{3})+(,\d{1,2})?$/', $texto)) {
            // Tira os pontos de milhar e troca a vírgula por ponto.
            return str_replace(['.', ','], ['', '.'], $texto);
        }

        // Ponto decimal: "1234.56" (é como o banco devolve o preço).
        if (preg_match('/^\d+\.\d{1,2}$/', $texto)) {
            return $texto;
        }

        return null;
    }

    /**
     * Traduz o erro do banco ao gravar (inserir ou atualizar) para uma mensagem.
     *
     * O validar() já confere tudo isso; estes erros só acontecem se algo mudar
     * entre a validação e a gravação (ex.: o fabricante foi excluído nesse meio-tempo).
     *
     * @param mysqli_sql_exception $e o erro lançado pelo mysqli
     * @return string a mensagem para mostrar no formulário
     */
    private function mensagemErroGravacao(mysqli_sql_exception $e): string
    {
        // 1452 = a chave estrangeira recusou: o fabricante não existe.
        if ($e->getCode() === 1452) {
            return 'O fabricante escolhido não existe mais. Selecione outro.';
        }

        // 4025 = algum CHECK da tabela recusou o valor.
        if ($e->getCode() === 4025) {
            return 'Algum valor está fora das regras do cadastro. Confira os campos.';
        }

        // Qualquer outro erro do banco segue para a página de erro.
        throw $e;
    }
}
