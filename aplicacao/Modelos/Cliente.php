<?php

/**
 * Modelo dos clientes: todo o SQL dos clientes fica aqui.
 *
 * Um cliente ocupa DUAS tabelas (herança/especialização):
 *   pessoa  → dados comuns a clientes e engenheiros:
 *             id, cidade_id, nome, telefone, email, logradouro, numero, bairro
 *   cliente → o que só o cliente tem: id, pessoa_id, cpfCnpj
 *
 * A mesma pessoa pode ser cliente e engenheiro ao mesmo tempo (RN12):
 * nesse caso ela tem uma linha em "pessoa", uma em "cliente" e uma em "engenheiro".
 *
 * Regras garantidas pelo banco:
 *   - cpfCnpj único (uk_cliente_cpf_cnpj) e só com 11 ou 14 dígitos (ck_cliente_cpf_cnpj, RN01);
 *   - uma pessoa só pode ser cliente uma vez (uk_cliente_pessoa);
 *   - cidade_id precisa existir em "cidade";
 *   - cliente com obras não pode ser excluído (fk_obra_cliente, RN03).
 *
 * Nas funções que gravam, os dados de pessoa vão num array com as chaves
 * 'cidade_id', 'nome', 'telefone', 'email', 'logradouro', 'numero' e 'bairro'
 * (são 7 valores: em array, não dá para trocar a ordem sem querer).
 *
 * Uso:
 *   $clientes = Cliente::listar();
 *   $cliente  = Cliente::buscar(3);
 *   $semEng   = Cliente::listarSemEngenheiro();   // para o formulário de engenheiros (RN12)
 *   $id       = Cliente::inserir($pessoa, '12345678901');
 *   $id       = Cliente::inserirDePessoa(10, '12345678901');   // pessoa que já é engenheiro
 *   Cliente::atualizar(3, $pessoa, '12345678000199');
 *   Cliente::excluir(3);
 */
class Cliente
{
    /**
     * O SELECT usado no listar() e no buscar(): um cliente com os dados da pessoa e da cidade.
     *
     * Três tabelas juntas:
     *   cliente → pessoa (pelo pessoa_id) → cidade (pelo cidade_id da pessoa).
     * O EXISTS responde "esta pessoa também é engenheiro?" (1 = sim, 0 = não).
     */
    private const SELECT = 'SELECT cliente.id,
                                   cliente.pessoa_id,
                                   cliente.cpfCnpj,
                                   pessoa.nome,
                                   pessoa.telefone,
                                   pessoa.email,
                                   pessoa.logradouro,
                                   pessoa.numero,
                                   pessoa.bairro,
                                   pessoa.cidade_id,
                                   cidade.nome AS cidade,
                                   cidade.uf,
                                   EXISTS (
                                       SELECT 1
                                       FROM engenheiro
                                       WHERE engenheiro.pessoa_id = pessoa.id
                                   ) AS ehEngenheiro
                            FROM cliente
                            INNER JOIN pessoa ON pessoa.id = cliente.pessoa_id
                            INNER JOIN cidade ON cidade.id = pessoa.cidade_id';

    /**
     * Devolve os clientes, ordenados por nome.
     *
     * Com $busca, traz só os clientes cujo nome contém o texto ou cujo CPF/CNPJ
     * contém os números digitados: "maria" encontra pelo nome, e "104.332" ou
     * "104332" encontram o CPF 10433218100 (pontos, traços e barras são ignorados).
     *
     * @param string $busca parte do nome ou do CPF/CNPJ; vazio traz todos
     * @return array lista de clientes; cada um é um array com as chaves 'id', 'pessoa_id',
     *               'cpfCnpj', 'nome', 'telefone', 'email', 'logradouro', 'numero',
     *               'bairro', 'cidade_id', 'cidade', 'uf' e 'ehEngenheiro' (1 ou 0)
     */
    public static function listar(string $busca = ''): array
    {
        $bd = Conexao::obter();

        $sql = self::SELECT . '
                WHERE pessoa.nome LIKE ? OR cliente.cpfCnpj LIKE ?
                ORDER BY pessoa.nome';

        // No LIKE, % quer dizer "qualquer texto" e _ quer dizer "qualquer letra".
        // addcslashes põe uma \ antes desses símbolos para serem procurados como texto comum.
        $padraoNome = '%' . addcslashes($busca, '%_\\') . '%';

        // O CPF/CNPJ é gravado só com números. preg_replace('/\D/', '', ...) apaga
        // tudo o que não é dígito (\D): "104.332.181-00" vira "10433218100".
        $digitos = preg_replace('/\D/', '', $busca);

        // Se a busca não tem nenhum número ("maria"), o padrão do documento fica igual
        // ao do nome, que nunca combina com um CPF (só números). Sem isso, seria '%%',
        // que traz TODOS os clientes.
        $padraoDocumento = $digitos === '' ? $padraoNome : '%' . $digitos . '%';

        $comando = $bd->prepare($sql);
        $comando->bind_param('ss', $padraoNome, $padraoDocumento);
        $comando->execute();

        return $comando->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    /**
     * Devolve os clientes que AINDA NÃO são engenheiros, ordenados por nome.
     *
     * Usado no formulário de engenheiros (UC03, RN12): o usuário escolhe um
     * cliente da lista, e o engenheiro é criado aproveitando os dados de pessoa
     * dele (Engenheiro::inserirDePessoa). Quem já é engenheiro fica de fora,
     * porque uma pessoa só pode ser engenheiro uma vez.
     *
     * Só entram clientes com CPF (11 dígitos): engenheiro é pessoa física, então
     * uma empresa (CNPJ, 14 dígitos) nunca pode virar engenheiro.
     *
     * É o "espelho" do Engenheiro::listarSemCliente().
     *
     * @return array mesmas chaves do listar() (com 'ehEngenheiro' sempre 0)
     */
    public static function listarSemEngenheiro(): array
    {
        $bd = Conexao::obter();

        // NOT EXISTS: "não existe nenhum engenheiro com o pessoa_id deste cliente".
        // CHAR_LENGTH(cpfCnpj) = 11: só CPF (pessoa física).
        // Sem "?" (nenhum valor vindo do usuário), então não precisa de prepare:
        // o query() executa o SQL direto.
        $sql = self::SELECT . '
                WHERE CHAR_LENGTH(cliente.cpfCnpj) = 11
                  AND NOT EXISTS (
                      SELECT 1
                      FROM engenheiro
                      WHERE engenheiro.pessoa_id = pessoa.id
                  )
                ORDER BY pessoa.nome';

        return $bd->query($sql)->fetch_all(MYSQLI_ASSOC);
    }

    /**
     * Busca um cliente pelo id (o id da tabela cliente, não o da pessoa).
     *
     * @param int $id id do cliente
     * @return array|null o cliente (as mesmas chaves do listar()),
     *                    ou null se não existir cliente com esse id
     */
    public static function buscar(int $id): ?array
    {
        $bd = Conexao::obter();

        $sql = self::SELECT . '
                WHERE cliente.id = ?';

        $comando = $bd->prepare($sql);
        $comando->bind_param('i', $id);
        $comando->execute();

        // fetch_assoc: lê UMA linha. Sem linha (id não existe), vem null.
        $cliente = $comando->get_result()->fetch_assoc();

        return $cliente ?: null;
    }

    /**
     * Cadastra um cliente novo: grava a pessoa e o cliente numa TRANSAÇÃO.
     *
     * Transação: os dois INSERTs valem juntos ou não valem nenhum. Se o segundo
     * falhar (ex.: CPF repetido), o primeiro é desfeito (rollback) e não sobra
     * uma pessoa "solta", sem cliente.
     *
     * Erros que o banco pode devolver (mysqli_sql_exception):
     *   1062: o CPF/CNPJ já pertence a outro cliente;
     *   1452: a cidade não existe;
     *   4025: o CPF/CNPJ não tem 11 nem 14 dígitos (CHECK).
     *
     * @param array  $pessoa  dados da pessoa (as 7 chaves descritas no topo da classe)
     * @param string $cpfCnpj CPF (11 dígitos) ou CNPJ (14 dígitos), só números
     * @return int id gerado para o cliente novo (o da tabela cliente)
     */
    public static function inserir(array $pessoa, string $cpfCnpj): int
    {
        $bd = Conexao::obter();

        // Começa a transação: daqui até o commit(), nada fica gravado de vez.
        $bd->begin_transaction();

        try {
            // 1. A pessoa.
            $sql = 'INSERT INTO pessoa (cidade_id, nome, telefone, email, logradouro, numero, bairro)
                    VALUES (?, ?, ?, ?, ?, ?, ?)';

            $comando = $bd->prepare($sql);

            // "issssss": cidade_id (inteiro) e os outros 6 como texto.
            // email null: o mysqli envia NULL (o e-mail é opcional).
            $comando->bind_param(
                'issssss',
                $pessoa['cidade_id'],
                $pessoa['nome'],
                $pessoa['telefone'],
                $pessoa['email'],
                $pessoa['logradouro'],
                $pessoa['numero'],
                $pessoa['bairro']
            );
            $comando->execute();

            // id que o AUTO_INCREMENT gerou para a pessoa: é o pessoa_id do cliente.
            $pessoaId = $comando->insert_id;

            // 2. O cliente, ligado à pessoa que acabou de ser criada.
            $idCliente = self::inserirLinhaCliente($pessoaId, $cpfCnpj);

            // Deu tudo certo: grava as duas linhas de vez.
            $bd->commit();

            return $idCliente;
        } catch (Throwable $e) {
            // Algo falhou: desfaz o que foi feito desde o begin_transaction()
            // e repassa o erro para quem chamou (o controlador trata o código).
            $bd->rollback();
            throw $e;
        }
    }

    /**
     * Torna cliente uma pessoa que JÁ existe (por exemplo, um engenheiro que vai
     * contratar uma usina para a própria casa, RN12). Os dados de pessoa são
     * aproveitados; só a linha de "cliente" é criada.
     *
     * Erros que o banco pode devolver (mysqli_sql_exception):
     *   1062: a pessoa já é cliente (uk_cliente_pessoa) ou o CPF/CNPJ já pertence a outro cliente;
     *   1452: a pessoa não existe;
     *   4025: o CPF/CNPJ não tem 11 nem 14 dígitos.
     *
     * @param int    $pessoaId id da pessoa (tabela pessoa)
     * @param string $cpfCnpj  CPF ou CNPJ, só números
     * @return int id gerado para o cliente novo
     */
    public static function inserirDePessoa(int $pessoaId, string $cpfCnpj): int
    {
        // Um INSERT só: não precisa de transação.
        return self::inserirLinhaCliente($pessoaId, $cpfCnpj);
    }

    /**
     * Altera os dados de um cliente: os da pessoa e o CPF/CNPJ.
     *
     * Um UPDATE só, em duas tabelas ao mesmo tempo (UPDATE com JOIN). Por ser um
     * comando só, ele já é atômico: ou muda tudo, ou não muda nada.
     *
     * Atenção (RN12): se a pessoa também for engenheiro, os dados de pessoa
     * (nome, telefone, endereço...) mudam para os dois papéis, porque são a mesma linha.
     *
     * Pode devolver os mesmos erros do inserir() (1062, 1452 e 4025).
     *
     * @param int    $id      id do cliente que será alterado
     * @param array  $pessoa  novos dados da pessoa (as 7 chaves descritas no topo da classe)
     * @param string $cpfCnpj novo CPF ou CNPJ, só números
     */
    public static function atualizar(int $id, array $pessoa, string $cpfCnpj): void
    {
        $bd = Conexao::obter();

        // O JOIN liga o cliente à sua pessoa; o SET muda colunas das duas tabelas.
        // O WHERE é essencial: sem ele, o UPDATE mudaria TODOS os clientes.
        $sql = 'UPDATE cliente
                INNER JOIN pessoa ON pessoa.id = cliente.pessoa_id
                SET cliente.cpfCnpj   = ?,
                    pessoa.cidade_id  = ?,
                    pessoa.nome       = ?,
                    pessoa.telefone   = ?,
                    pessoa.email      = ?,
                    pessoa.logradouro = ?,
                    pessoa.numero     = ?,
                    pessoa.bairro     = ?
                WHERE cliente.id = ?';

        $comando = $bd->prepare($sql);

        // "sissssssi": cpfCnpj (texto), cidade_id (inteiro), 6 textos, id (inteiro).
        $comando->bind_param(
            'sissssssi',
            $cpfCnpj,
            $pessoa['cidade_id'],
            $pessoa['nome'],
            $pessoa['telefone'],
            $pessoa['email'],
            $pessoa['logradouro'],
            $pessoa['numero'],
            $pessoa['bairro'],
            $id
        );
        $comando->execute();
    }

    /**
     * Exclui um cliente. A pessoa também é excluída, a menos que ela seja
     * engenheiro (RN12): nesse caso ela continua existindo, só deixa de ser cliente.
     *
     * Os dois DELETEs ficam numa transação. Se o cliente tiver obras, a chave
     * estrangeira fk_obra_cliente (ON DELETE RESTRICT) recusa o primeiro DELETE com
     * o código 1451 (RN03), nada é excluído e o erro segue para o controlador.
     *
     * @param int $id id do cliente que será excluído
     */
    public static function excluir(int $id): void
    {
        $bd = Conexao::obter();

        $cliente = self::buscar($id);

        // Cliente que não existe: não há nada a excluir.
        if ($cliente === null) {
            return;
        }

        $pessoaId = $cliente['pessoa_id'];

        $bd->begin_transaction();

        try {
            // 1. O cliente. (1451 aqui se ele tiver obras.)
            $comando = $bd->prepare('DELETE FROM cliente WHERE id = ?');
            $comando->bind_param('i', $id);
            $comando->execute();

            // 2. A pessoa, SÓ se ela não for engenheiro.
            // NOT EXISTS: "não existe nenhum engenheiro com este pessoa_id".
            $sql = 'DELETE FROM pessoa
                    WHERE id = ?
                      AND NOT EXISTS (
                          SELECT 1
                          FROM engenheiro
                          WHERE engenheiro.pessoa_id = ?
                      )';

            $comando = $bd->prepare($sql);

            // O mesmo id nos dois "?": o da pessoa e o do engenheiro procurado.
            $comando->bind_param('ii', $pessoaId, $pessoaId);
            $comando->execute();

            $bd->commit();
        } catch (Throwable $e) {
            $bd->rollback();
            throw $e;
        }
    }

    /**
     * Grava a linha da tabela cliente (usada pelo inserir() e pelo inserirDePessoa()).
     *
     * @param int    $pessoaId id da pessoa
     * @param string $cpfCnpj  CPF ou CNPJ, só números
     * @return int id gerado para o cliente
     */
    private static function inserirLinhaCliente(int $pessoaId, string $cpfCnpj): int
    {
        $bd = Conexao::obter();

        $comando = $bd->prepare('INSERT INTO cliente (pessoa_id, cpfCnpj) VALUES (?, ?)');

        // "is": pessoa_id (inteiro) e cpfCnpj (texto: tem zeros à esquerda, como "08386379499").
        $comando->bind_param('is', $pessoaId, $cpfCnpj);
        $comando->execute();

        return $comando->insert_id;
    }
}
