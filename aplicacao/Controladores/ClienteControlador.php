<?php

/**
 * Controlador dos clientes (CRUD das tabelas "pessoa" + "cliente").
 *
 * URL: index.php?pagina=clientes&acao=...
 *   index     → lista os clientes
 *   criar     → mostra o formulário para cadastrar um cliente novo
 *   salvar    → recebe o formulário (POST) e grava o cliente novo
 *   editar    → mostra o formulário preenchido com um cliente existente (&id=...)
 *   atualizar → recebe o formulário de edição (POST) e grava as alterações (&id=...)
 *   excluir   → exclui um cliente (POST, &id=...)
 *
 * O id usado nas URLs é o da tabela cliente (o mesmo de obra.cliente_id),
 * não o da pessoa. Quem sabe gravar nas duas tabelas é o modelo Cliente.
 *
 * Como no EquipamentoControlador, o formulário é lido como texto (lerCampos),
 * conferido (validar) e só então transformado no formato do banco (converter).
 * CPF/CNPJ e telefone podem ser digitados com ou sem pontuação:
 * "104.332.181-00" e "10433218100" valem o mesmo; o banco guarda só os números.
 */
class ClienteControlador extends Controlador
{
    /**
     * Lista os clientes, com filtro opcional pelo nome ou pelo CPF/CNPJ.
     * URL: index.php?pagina=clientes&busca=maria
     */
    public function index(): void
    {
        // is_string: ignora o que não for texto (ex.: busca[]=x).
        $busca = is_string($_GET['busca'] ?? null) ? trim($_GET['busca']) : '';

        $this->renderizar('clientes/index', [
            'titulo'   => 'Clientes',
            'clientes' => Cliente::listar($busca),
            'busca'    => $busca,
        ]);
    }

    /**
     * Mostra o formulário vazio para cadastrar um cliente novo.
     * O formulário envia os dados para a ação "salvar".
     */
    public function criar(): void
    {
        $this->renderizarFormulario('Novo cliente', [], null);
    }

    /**
     * Recebe o formulário de cliente novo e grava no banco
     * (pessoa + cliente, numa transação feita pelo modelo).
     *
     * Deu certo: volta para a listagem.
     * Deu erro: mostra o formulário de novo, com a mensagem e o que foi digitado.
     */
    public function salvar(): void
    {
        // Só aceita o envio do formulário (POST). Quem abrir pela URL vai para o formulário.
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirecionar('index.php?pagina=clientes&acao=criar');
        }

        // 1. Lê os campos como texto (é o que volta para o formulário se der erro).
        $campos = $this->lerCampos();

        // 2. Valida (a mesma regra vale para o atualizar).
        $erro = $this->validar($campos);

        // 3. Sem erro de validação: converte e tenta gravar.
        if ($erro === null) {
            $dados = $this->converter($campos);

            try {
                Cliente::inserir($dados['pessoa'], $dados['cpfCnpj']);
                $this->definirMensagem("Cliente {$dados['pessoa']['nome']} cadastrado com sucesso.");
                $this->redirecionar('index.php?pagina=clientes');
            } catch (mysqli_sql_exception $e) {
                $erro = $this->mensagemErroGravacao($e);
            }
        }

        // 4. Teve erro: mostra o formulário de novo, com o que o usuário digitou.
        $this->renderizarFormulario('Novo cliente', $campos, $erro);
    }

    /**
     * Mostra o formulário preenchido com os dados de um cliente existente.
     * URL: index.php?pagina=clientes&acao=editar&id=3
     *
     * Como o cliente tem 'id', o formulário envia para a ação "atualizar".
     */
    public function editar(): void
    {
        // (int): o id vem da URL como texto; vira número ("abc" ou ausente vira 0).
        $id = (int) ($_GET['id'] ?? 0);

        $cliente = Cliente::buscar($id);

        if ($cliente === null) {
            $this->definirMensagem('Cliente não encontrado.', 'erro');
            $this->redirecionar('index.php?pagina=clientes');
        }

        // O banco guarda só os números; no formulário eles aparecem pontuados,
        // mais fáceis de conferir: "10433218100" → "104.332.181-00".
        $cliente['cpfCnpj']  = self::formatarCpfCnpj($cliente['cpfCnpj']);
        $cliente['telefone'] = self::formatarTelefone($cliente['telefone']);

        // O e-mail vazio vem do banco como null; no formulário vira texto vazio.
        $cliente['email'] = $cliente['email'] ?? '';

        $this->renderizarFormulario('Editar cliente', $cliente, null);
    }

    /**
     * Recebe o formulário de edição e grava as alterações do cliente.
     * URL: index.php?pagina=clientes&acao=atualizar&id=3 (POST)
     *
     * Se a pessoa também for engenheiro, nome, telefone, e-mail e endereço
     * mudam para os dois cadastros: é a mesma linha da tabela pessoa (RN12).
     */
    public function atualizar(): void
    {
        // O id vem na URL do formulário (action="...&acao=atualizar&id=3").
        $id = (int) ($_GET['id'] ?? 0);

        // Só aceita o envio do formulário (POST). Quem abrir pela URL vai para a edição.
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirecionar("index.php?pagina=clientes&acao=editar&id=$id");
        }

        // O cliente precisa existir: o UPDATE de um id inexistente não dá erro,
        // só não muda nada, e o usuário veria um "atualizado" falso.
        $clienteAtual = Cliente::buscar($id);

        if ($clienteAtual === null) {
            $this->definirMensagem('Cliente não encontrado.', 'erro');
            $this->redirecionar('index.php?pagina=clientes');
        }

        // 1. Lê os campos como texto (igual ao salvar).
        $campos = $this->lerCampos();

        // 2. Valida com as mesmas regras do cadastro.
        $erro = $this->validar($campos);

        // 3. Sem erro de validação: converte e tenta gravar.
        if ($erro === null) {
            $dados = $this->converter($campos);

            try {
                Cliente::atualizar($id, $dados['pessoa'], $dados['cpfCnpj']);
                $this->definirMensagem("Cliente {$dados['pessoa']['nome']} atualizado com sucesso.");
                $this->redirecionar('index.php?pagina=clientes');
            } catch (mysqli_sql_exception $e) {
                $erro = $this->mensagemErroGravacao($e);
            }
        }

        // 4. Teve erro: formulário de novo. O 'id' faz o formulário continuar
        // enviando para "atualizar" (sem ele, viraria um cadastro novo).
        // O 'ehEngenheiro' não vem do formulário: é copiado do banco, para o
        // formulário continuar mostrando o aviso de que a pessoa também é engenheiro.
        $campos['id']           = $id;
        $campos['ehEngenheiro'] = $clienteAtual['ehEngenheiro'];
        $this->renderizarFormulario('Editar cliente', $campos, $erro);
    }

    /**
     * Exclui um cliente e volta para a listagem com o aviso do resultado.
     * URL: index.php?pagina=clientes&acao=excluir&id=3 (POST)
     *
     * Cliente com obras não pode ser excluído (RN03). Se a pessoa também for
     * engenheiro, ela continua no cadastro de engenheiros (RN12): o modelo
     * só apaga a linha de pessoa quando ela não tem mais nenhum papel.
     */
    public function excluir(): void
    {
        $id = (int) ($_GET['id'] ?? 0);

        // Excluir altera dados: só por POST (um botão de formulário), nunca por um link.
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirecionar('index.php?pagina=clientes');
        }

        // Busca antes para avisar se não existir e para usar o nome no aviso.
        $cliente = Cliente::buscar($id);

        if ($cliente === null) {
            $this->definirMensagem('Cliente não encontrado.', 'erro');
            $this->redirecionar('index.php?pagina=clientes');
        }

        $nome = $cliente['nome'];

        try {
            Cliente::excluir($id);

            $mensagem = "Cliente $nome excluído com sucesso.";

            // RN12: a pessoa continua existindo como engenheiro; avisa o usuário.
            if ($cliente['ehEngenheiro']) {
                $mensagem .= ' Os dados continuam no cadastro de engenheiros.';
            }

            $this->definirMensagem($mensagem);
        } catch (mysqli_sql_exception $e) {
            // 1451 = a chave estrangeira fk_obra_cliente recusou: o cliente tem obras.
            // Qualquer outro erro do banco segue para a página de erro.
            if ($e->getCode() !== 1451) {
                throw $e;
            }
            $this->definirMensagem(
                "O cliente $nome não pode ser excluído porque tem obras cadastradas.",
                'erro'
            );
        }

        // Nos dois casos (excluiu ou não), volta para a listagem, que mostra o aviso.
        $this->redirecionar('index.php?pagina=clientes');
    }

    // -------------------------------------------------------------------------
    // Funções de apoio (private: só esta classe usa)
    // -------------------------------------------------------------------------

    /**
     * Mostra o formulário de cliente, sempre com a lista de cidades (para o <select>).
     *
     * @param string      $titulo  título da página
     * @param array       $cliente valores dos campos (vazio ao cadastrar)
     * @param string|null $erro    mensagem de erro, ou null
     */
    private function renderizarFormulario(string $titulo, array $cliente, ?string $erro): void
    {
        $this->renderizar('clientes/formulario', [
            'titulo'  => $titulo,
            'cliente' => $cliente,
            'cidades' => Cidade::listar(),
            'erro'    => $erro,
        ]);
    }

    /**
     * Lê os campos do formulário, como texto e sem os espaços das pontas.
     *
     * As chaves são os nomes das colunas, as mesmas que o Cliente::buscar() devolve.
     *
     * @return array textos com as chaves 'nome', 'cpfCnpj', 'telefone', 'email',
     *               'logradouro', 'numero', 'bairro' e 'cidade_id'
     */
    private function lerCampos(): array
    {
        $campos = [];

        foreach (['nome', 'cpfCnpj', 'telefone', 'email', 'logradouro', 'numero', 'bairro', 'cidade_id'] as $nome) {
            // is_string: ignora o que não for texto (ex.: alguém enviando nome[]=x).
            $campos[$nome] = is_string($_POST[$nome] ?? null) ? trim($_POST[$nome]) : '';
        }

        return $campos;
    }

    /**
     * Confere os campos do formulário (usado no salvar e no atualizar).
     *
     * As regras repetem as da tabela (tamanhos das colunas, o CHECK do CPF/CNPJ
     * e a chave estrangeira da cidade), para o usuário receber uma mensagem clara.
     *
     * @param array $campos os textos devolvidos por lerCampos()
     * @return string|null a mensagem do primeiro problema encontrado, ou null se estiver tudo certo
     */
    private function validar(array $campos): ?string
    {
        if ($campos['nome'] === '') {
            return 'Informe o nome do cliente.';
        }

        // mb_strlen conta letras. Os limites são os tamanhos das colunas.
        if (mb_strlen($campos['nome']) > 100) {
            return 'O nome pode ter no máximo 100 caracteres.';
        }

        // --- CPF/CNPJ (RN01) ---
        if ($campos['cpfCnpj'] === '') {
            return 'Informe o CPF ou o CNPJ.';
        }

        // Aceita só números e a pontuação de costume (ponto, traço, barra e espaço).
        // Sem esta conferência, "1234567890a1" viraria "12345678901" sem o usuário perceber.
        if (!preg_match('/^[\d.\/\s-]+$/', $campos['cpfCnpj'])) {
            return 'O CPF/CNPJ deve ter só números (pontos, traços e barra são aceitos).';
        }

        // O mesmo CHECK do banco: 11 dígitos (CPF) ou 14 dígitos (CNPJ).
        $digitos = self::somenteDigitos($campos['cpfCnpj']);

        if (strlen($digitos) !== 11 && strlen($digitos) !== 14) {
            return 'O CPF deve ter 11 dígitos e o CNPJ, 14.';
        }

        // --- Telefone: só números, com DDD (VARCHAR(11)) ---
        if ($campos['telefone'] === '') {
            return 'Informe o telefone.';
        }

        if (!preg_match('/^[\d()\s-]+$/', $campos['telefone'])) {
            return 'O telefone deve ter só números (parênteses, traço e espaço são aceitos).';
        }

        // DDD + número: 10 dígitos (fixo, "3733211234") ou 11 (celular, "37988887777").
        $digitos = self::somenteDigitos($campos['telefone']);

        if (strlen($digitos) !== 10 && strlen($digitos) !== 11) {
            return 'Informe o telefone com DDD (10 ou 11 dígitos).';
        }

        // --- E-mail: opcional; se for informado, precisa ser um e-mail válido ---
        if ($campos['email'] !== '') {
            // FILTER_VALIDATE_EMAIL: devolve false se não tiver o formato nome@dominio.
            if (filter_var($campos['email'], FILTER_VALIDATE_EMAIL) === false) {
                return 'E-mail inválido.';
            }

            if (mb_strlen($campos['email']) > 100) {
                return 'O e-mail pode ter no máximo 100 caracteres.';
            }
        }

        // --- Endereço ---
        if ($campos['logradouro'] === '') {
            return 'Informe o logradouro (rua, avenida...).';
        }

        if (mb_strlen($campos['logradouro']) > 100) {
            return 'O logradouro pode ter no máximo 100 caracteres.';
        }

        // O número é texto: aceita "S/N" ou "120-A".
        if ($campos['numero'] === '') {
            return 'Informe o número do endereço (ou S/N).';
        }

        if (mb_strlen($campos['numero']) > 10) {
            return 'O número pode ter no máximo 10 caracteres.';
        }

        if ($campos['bairro'] === '') {
            return 'Informe o bairro.';
        }

        if (mb_strlen($campos['bairro']) > 60) {
            return 'O bairro pode ter no máximo 60 caracteres.';
        }

        // A cidade precisa existir (é o que a chave estrangeira exige).
        $cidadeId = filter_var($campos['cidade_id'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

        if ($cidadeId === false || Cidade::buscar($cidadeId) === null) {
            return 'Selecione uma cidade.';
        }

        return null;
    }

    /**
     * Transforma os textos (já validados) no formato que o modelo espera.
     *
     * @param array $campos os textos devolvidos por lerCampos(), já aprovados no validar()
     * @return array ['pessoa' => os 7 dados de pessoa, 'cpfCnpj' => só os números]
     */
    private function converter(array $campos): array
    {
        return [
            'pessoa' => [
                'cidade_id'  => (int) $campos['cidade_id'],
                'nome'       => $campos['nome'],
                'telefone'   => self::somenteDigitos($campos['telefone']),
                // Campo vazio vira null: o banco grava NULL (o e-mail é opcional).
                'email'      => $campos['email'] === '' ? null : $campos['email'],
                'logradouro' => $campos['logradouro'],
                'numero'     => $campos['numero'],
                'bairro'     => $campos['bairro'],
            ],
            'cpfCnpj' => self::somenteDigitos($campos['cpfCnpj']),
        ];
    }

    /**
     * Tira tudo o que não é dígito: "104.332.181-00" → "10433218100".
     *
     * @param string $texto texto digitado
     * @return string só os números
     */
    private static function somenteDigitos(string $texto): string
    {
        // \D = qualquer caractere que NÃO seja dígito.
        return preg_replace('/\D/', '', $texto);
    }

    /**
     * Põe a pontuação no CPF ou CNPJ para mostrar no formulário.
     *   "10433218100"    → "104.332.181-00"      (CPF)
     *   "31034131000113" → "31.034.131/0001-13"  (CNPJ)
     *
     * @param string $numeros CPF (11 dígitos) ou CNPJ (14 dígitos), só números
     * @return string o documento pontuado (ou o próprio texto, se não tiver 11 nem 14 dígitos)
     */
    private static function formatarCpfCnpj(string $numeros): string
    {
        // preg_replace com grupos: cada (\d{3}) guarda um pedaço, e $1, $2... os devolvem
        // na ordem, agora com a pontuação entre eles.
        if (strlen($numeros) === 11) {
            return preg_replace('/^(\d{3})(\d{3})(\d{3})(\d{2})$/', '$1.$2.$3-$4', $numeros);
        }

        if (strlen($numeros) === 14) {
            return preg_replace('/^(\d{2})(\d{3})(\d{3})(\d{4})(\d{2})$/', '$1.$2.$3/$4-$5', $numeros);
        }

        return $numeros;
    }

    /**
     * Põe a pontuação no telefone para mostrar no formulário.
     *   "37981110011" → "(37) 98111-0011"  (celular, 11 dígitos)
     *   "3733211234"  → "(37) 3321-1234"   (fixo, 10 dígitos)
     *
     * @param string $numeros telefone com DDD, só números
     * @return string o telefone pontuado (ou o próprio texto, se não tiver 10 nem 11 dígitos)
     */
    private static function formatarTelefone(string $numeros): string
    {
        // (\d{4,5}): de 4 a 5 dígitos, para servir ao fixo e ao celular.
        return preg_replace('/^(\d{2})(\d{4,5})(\d{4})$/', '($1) $2-$3', $numeros);
    }

    /**
     * Traduz o erro do banco ao gravar (inserir ou atualizar) para uma mensagem.
     *
     * @param mysqli_sql_exception $e o erro lançado pelo mysqli
     * @return string a mensagem para mostrar no formulário
     */
    private function mensagemErroGravacao(mysqli_sql_exception $e): string
    {
        // 1062 = valor repetido numa chave única. A tabela cliente tem duas
        // (uk_cliente_cpf_cnpj e uk_cliente_pessoa); a mensagem do banco diz qual
        // recusou. Aqui só o CPF/CNPJ pode repetir, porque a pessoa é sempre nova.
        if ($e->getCode() === 1062 && str_contains($e->getMessage(), 'uk_cliente_cpf_cnpj')) {
            return 'Este CPF/CNPJ já pertence a outro cliente.';
        }

        // 1452 = a chave estrangeira recusou: a cidade não existe.
        if ($e->getCode() === 1452) {
            return 'A cidade escolhida não existe mais. Selecione outra.';
        }

        // 4025 = algum CHECK da tabela recusou o valor.
        if ($e->getCode() === 4025) {
            return 'Algum valor está fora das regras do cadastro. Confira os campos.';
        }

        // Qualquer outro erro do banco segue para a página de erro.
        throw $e;
    }
}
