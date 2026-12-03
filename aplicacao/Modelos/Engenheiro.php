<?php

/**
 * Modelo dos engenheiros: todo o SQL dos engenheiros fica aqui.
 *
 * Igual ao modelo Cliente, um engenheiro ocupa DUAS tabelas (herança/especialização):
 *   pessoa     → dados comuns a clientes e engenheiros:
 *                id, cidade_id, nome, telefone, email, logradouro, numero, bairro
 *   engenheiro → o que só o engenheiro tem: id, pessoa_id, crea
 *
 * A mesma pessoa pode ser engenheiro e cliente ao mesmo tempo (RN12).
 *
 * Regras garantidas pelo banco:
 *   - crea único (uk_engenheiro_crea, RN02);
 *   - uma pessoa só pode ser engenheiro uma vez (uk_engenheiro_pessoa);
 *   - cidade_id precisa existir em "cidade";
 *   - engenheiro responsável por obras não pode ser excluído (fk_obra_engenheiro).
 *
 * Nas funções que gravam, os dados de pessoa vão num array com as chaves
 * 'cidade_id', 'nome', 'telefone', 'email', 'logradouro', 'numero' e 'bairro'
 * (o mesmo array do modelo Cliente).
 *
 * Uso:
 *   $engenheiros = Engenheiro::listar();
 *   $engenheiro  = Engenheiro::buscar(3);
 *   $disponiveis = Engenheiro::listarSemCliente();   // para o formulário de clientes (RN12)
 *   $id          = Engenheiro::inserir($pessoa, '0412345611D-MG');
 *   $id          = Engenheiro::inserirDePessoa(11, '0412345611D-MG');   // pessoa que já é cliente
 *   Engenheiro::atualizar(3, $pessoa, '0412345603D-MG');
 *   Engenheiro::excluir(3);
 */
class Engenheiro
{
    /**
     * O SELECT usado no listar(), no listarSemCliente() e no buscar():
     * um engenheiro com os dados da pessoa e da cidade.
     *
     * Três tabelas juntas:
     *   engenheiro → pessoa (pelo pessoa_id) → cidade (pelo cidade_id da pessoa).
     * O EXISTS responde "esta pessoa também é cliente?" (1 = sim, 0 = não).
     */
    private const SELECT = 'SELECT engenheiro.id,
                                   engenheiro.pessoa_id,
                                   engenheiro.crea,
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
                                       FROM cliente
                                       WHERE cliente.pessoa_id = pessoa.id
                                   ) AS ehCliente
                            FROM engenheiro
                            INNER JOIN pessoa ON pessoa.id = engenheiro.pessoa_id
                            INNER JOIN cidade ON cidade.id = pessoa.cidade_id';

    /**
     * Devolve os engenheiros, ordenados por nome.
     *
     * Com $busca, traz só os engenheiros cujo nome ou CREA contém o texto:
     * "ana" encontra pelo nome e "D-GO" encontra os registrados em Goiás.
     * (O CREA tem letras e traço, então é procurado do jeito que foi digitado.)
     *
     * @param string $busca parte do nome ou do CREA; vazio traz todos
     * @return array lista de engenheiros; cada um é um array com as chaves 'id', 'pessoa_id',
     *               'crea', 'nome', 'telefone', 'email', 'logradouro', 'numero',
     *               'bairro', 'cidade_id', 'cidade', 'uf' e 'ehCliente' (1 ou 0)
     */
    public static function listar(string $busca = ''): array
    {
        $bd = Conexao::obter();

        $sql = self::SELECT . '
                WHERE pessoa.nome LIKE ? OR engenheiro.crea LIKE ?
                ORDER BY pessoa.nome';

        // No LIKE, % quer dizer "qualquer texto" e _ quer dizer "qualquer letra".
        // addcslashes põe uma \ antes desses símbolos para serem procurados como texto comum.
        // Busca vazia vira '%', que traz todos os engenheiros.
        $padrao = '%' . addcslashes($busca, '%_\\') . '%';

        $comando = $bd->prepare($sql);

        // O mesmo padrão nos dois "?": no nome e no CREA.
        $comando->bind_param('ss', $padrao, $padrao);
        $comando->execute();

        return $comando->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    /**
     * Devolve os engenheiros que AINDA NÃO são clientes, ordenados por nome.
     *
     * Usado no formulário de clientes (UC01, RN12): o usuário escolhe um
     * engenheiro da lista, e o cliente é criado aproveitando os dados de pessoa
     * dele (Cliente::inserirDePessoa). Quem já é cliente fica de fora, porque
     * uma pessoa só pode ser cliente uma vez.
     *
     * @return array mesmas chaves do listar() (com 'ehCliente' sempre 0)
     */
    public static function listarSemCliente(): array
    {
        $bd = Conexao::obter();

        // NOT EXISTS: "não existe nenhum cliente com o pessoa_id deste engenheiro".
        // Sem "?" (nenhum valor vindo do usuário), então não precisa de prepare:
        // o query() executa o SQL direto.
        $sql = self::SELECT . '
                WHERE NOT EXISTS (
                    SELECT 1
                    FROM cliente
                    WHERE cliente.pessoa_id = pessoa.id
                )
                ORDER BY pessoa.nome';

        return $bd->query($sql)->fetch_all(MYSQLI_ASSOC);
    }

    /**
     * Busca um engenheiro pelo id (o id da tabela engenheiro, não o da pessoa).
     *
     * @param int $id id do engenheiro
     * @return array|null o engenheiro (as mesmas chaves do listar()),
     *                    ou null se não existir engenheiro com esse id
     */
    public static function buscar(int $id): ?array
    {
        $bd = Conexao::obter();

        $sql = self::SELECT . '
                WHERE engenheiro.id = ?';

        $comando = $bd->prepare($sql);
        $comando->bind_param('i', $id);
        $comando->execute();

        // fetch_assoc: lê UMA linha. Sem linha (id não existe), vem null.
        $engenheiro = $comando->get_result()->fetch_assoc();

        return $engenheiro ?: null;
    }

    /**
     * Cadastra um engenheiro novo: grava a pessoa e o engenheiro numa TRANSAÇÃO.
     *
     * Os dois INSERTs valem juntos ou não vale nenhum: se o segundo falhar
     * (ex.: CREA repetido), o primeiro é desfeito e não sobra uma pessoa "solta".
     *
     * Erros que o banco pode devolver (mysqli_sql_exception):
     *   1062: o CREA já pertence a outro engenheiro (RN02);
     *   1452: a cidade não existe.
     *
     * @param array  $pessoa dados da pessoa (as 7 chaves descritas no topo da classe)
     * @param string $crea   número do registro no CREA (ex.: '0412345611D-MG')
     * @return int id gerado para o engenheiro novo (o da tabela engenheiro)
     */
    public static function inserir(array $pessoa, string $crea): int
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

            // id que o AUTO_INCREMENT gerou para a pessoa: é o pessoa_id do engenheiro.
            $pessoaId = $comando->insert_id;

            // 2. O engenheiro, ligado à pessoa que acabou de ser criada.
            $idEngenheiro = self::inserirLinhaEngenheiro($pessoaId, $crea);

            // Deu tudo certo: grava as duas linhas de vez.
            $bd->commit();

            return $idEngenheiro;
        } catch (Throwable $e) {
            // Algo falhou: desfaz o que foi feito desde o begin_transaction()
            // e repassa o erro para quem chamou (o controlador trata o código).
            $bd->rollback();
            throw $e;
        }
    }

    /**
     * Torna engenheiro uma pessoa que JÁ existe (por exemplo, um cliente que
     * foi contratado como engenheiro, RN12). Os dados de pessoa são aproveitados;
     * só a linha de "engenheiro" é criada.
     *
     * Erros que o banco pode devolver (mysqli_sql_exception):
     *   1062: a pessoa já é engenheiro (uk_engenheiro_pessoa) ou o CREA já
     *         pertence a outro engenheiro (uk_engenheiro_crea);
     *   1452: a pessoa não existe.
     *
     * @param int    $pessoaId id da pessoa (tabela pessoa)
     * @param string $crea     número do registro no CREA
     * @return int id gerado para o engenheiro novo
     */
    public static function inserirDePessoa(int $pessoaId, string $crea): int
    {
        // Um INSERT só: não precisa de transação.
        return self::inserirLinhaEngenheiro($pessoaId, $crea);
    }

    /**
     * Altera os dados de um engenheiro: os da pessoa e o CREA.
     *
     * Um UPDATE só, em duas tabelas ao mesmo tempo (UPDATE com JOIN), que já é
     * atômico: ou muda tudo, ou não muda nada.
     *
     * Atenção (RN12): se a pessoa também for cliente, os dados de pessoa
     * (nome, telefone, endereço...) mudam para os dois papéis, porque são a mesma linha.
     *
     * Pode devolver os mesmos erros do inserir() (1062 e 1452).
     *
     * @param int    $id     id do engenheiro que será alterado
     * @param array  $pessoa novos dados da pessoa (as 7 chaves descritas no topo da classe)
     * @param string $crea   novo número do CREA
     */
    public static function atualizar(int $id, array $pessoa, string $crea): void
    {
        $bd = Conexao::obter();

        // O JOIN liga o engenheiro à sua pessoa; o SET muda colunas das duas tabelas.
        // O WHERE é essencial: sem ele, o UPDATE mudaria TODOS os engenheiros.
        $sql = 'UPDATE engenheiro
                INNER JOIN pessoa ON pessoa.id = engenheiro.pessoa_id
                SET engenheiro.crea   = ?,
                    pessoa.cidade_id  = ?,
                    pessoa.nome       = ?,
                    pessoa.telefone   = ?,
                    pessoa.email      = ?,
                    pessoa.logradouro = ?,
                    pessoa.numero     = ?,
                    pessoa.bairro     = ?
                WHERE engenheiro.id = ?';

        $comando = $bd->prepare($sql);

        // "sissssssi": crea (texto), cidade_id (inteiro), 6 textos, id (inteiro).
        $comando->bind_param(
            'sissssssi',
            $crea,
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
     * Exclui um engenheiro. A pessoa também é excluída, a menos que ela seja
     * cliente (RN12): nesse caso ela continua existindo, só deixa de ser engenheiro.
     *
     * Os dois DELETEs ficam numa transação. Se o engenheiro for responsável por
     * alguma obra, a chave estrangeira fk_obra_engenheiro (ON DELETE RESTRICT)
     * recusa o primeiro DELETE com o código 1451, nada é excluído e o erro
     * segue para o controlador.
     *
     * @param int $id id do engenheiro que será excluído
     */
    public static function excluir(int $id): void
    {
        $bd = Conexao::obter();

        $engenheiro = self::buscar($id);

        // Engenheiro que não existe: não há nada a excluir.
        if ($engenheiro === null) {
            return;
        }

        $pessoaId = $engenheiro['pessoa_id'];

        $bd->begin_transaction();

        try {
            // 1. O engenheiro. (1451 aqui se ele for responsável por obras.)
            $comando = $bd->prepare('DELETE FROM engenheiro WHERE id = ?');
            $comando->bind_param('i', $id);
            $comando->execute();

            // 2. A pessoa, SÓ se ela não for cliente.
            // NOT EXISTS: "não existe nenhum cliente com este pessoa_id".
            $sql = 'DELETE FROM pessoa
                    WHERE id = ?
                      AND NOT EXISTS (
                          SELECT 1
                          FROM cliente
                          WHERE cliente.pessoa_id = ?
                      )';

            $comando = $bd->prepare($sql);

            // O mesmo id nos dois "?": o da pessoa e o do cliente procurado.
            $comando->bind_param('ii', $pessoaId, $pessoaId);
            $comando->execute();

            $bd->commit();
        } catch (Throwable $e) {
            $bd->rollback();
            throw $e;
        }
    }

    /**
     * Grava a linha da tabela engenheiro (usada pelo inserir() e pelo inserirDePessoa()).
     *
     * @param int    $pessoaId id da pessoa
     * @param string $crea     número do CREA
     * @return int id gerado para o engenheiro
     */
    private static function inserirLinhaEngenheiro(int $pessoaId, string $crea): int
    {
        $bd = Conexao::obter();

        $comando = $bd->prepare('INSERT INTO engenheiro (pessoa_id, crea) VALUES (?, ?)');

        // "is": pessoa_id (inteiro) e crea (texto).
        $comando->bind_param('is', $pessoaId, $crea);
        $comando->execute();

        return $comando->insert_id;
    }
}
