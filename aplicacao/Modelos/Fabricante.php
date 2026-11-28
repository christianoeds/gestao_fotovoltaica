<?php

/**
 * Modelo da tabela "fabricante": todo o SQL dos fabricantes fica aqui.
 *
 * Colunas: id, nome, paisOrigem
 * Regra: não pode haver dois fabricantes com o mesmo nome
 * (chave única uk_fabricante_nome).
 *
 * Uso:
 *   $fabricantes = Fabricante::listar();
 *   $fabricante  = Fabricante::buscar(3);
 *   $id          = Fabricante::inserir('Risen', 'China');
 *   Fabricante::atualizar(3, 'Risen', 'China');
 *   Fabricante::excluir(3);
 */
class Fabricante
{
    /**
     * Devolve os fabricantes, ordenados por nome.
     *
     * Com $busca, traz só os fabricantes cujo nome contém o texto, em qualquer
     * posição. A collation da coluna (utf8mb4_unicode_ci) ignora maiúsculas
     * e acentos: "weg" encontra "WEG".
     *
     * @param string $busca parte do nome para filtrar; vazio traz todos
     * @return array lista de fabricantes; cada um é um array com
     *               as chaves 'id', 'nome' e 'paisOrigem'
     */
    public static function listar(string $busca = ''): array
    {
        $bd = Conexao::obter();

        $sql = 'SELECT id, nome, paisOrigem
                FROM fabricante
                WHERE nome LIKE ?
                ORDER BY nome, paisOrigem';

        // No LIKE, % quer dizer "qualquer texto" e _ quer dizer "qualquer letra".
        // addcslashes põe uma \ antes desses símbolos se o usuário digitá-los,
        // para serem procurados como texto comum.
        // Os % das pontas: o texto pode estar no começo, no meio ou no fim do nome.
        // Busca vazia vira '%', que traz todos os fabricantes.
        $padrao = '%' . addcslashes($busca, '%_\\') . '%';

        $comando = $bd->prepare($sql);
        $comando->bind_param('s', $padrao);
        $comando->execute();

        return $comando->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    /**
     * Busca um fabricante pelo id.
     *
     * @param int $id id do fabricante
     * @return array|null o fabricante (chaves 'id', 'nome' e 'paisOrigem'),
     *                    ou null se não existir fabricante com esse id
     */
    public static function buscar(int $id): ?array
    {
        $bd = Conexao::obter();

        $sql = 'SELECT id, nome, paisOrigem
                FROM fabricante
                WHERE id = ?';

        $comando = $bd->prepare($sql);

        // "i": o valor é um inteiro.
        $comando->bind_param('i', $id);
        $comando->execute();

        // O resultado do SELECT, para ler as linhas como no listar().
        $resultado = $comando->get_result();

        // fetch_assoc: lê UMA linha. Sem linha (id não existe), vem null.
        $fabricante = $resultado->fetch_assoc();

        return $fabricante ?: null;
    }

    /**
     * Cadastra um fabricante novo.
     *
     * Se já existir um fabricante com o mesmo nome, o banco recusa
     * (chave única) e o mysqli lança uma mysqli_sql_exception com o código 1062.
     *
     * @param string $nome nome do fabricante
     * @param string $paisOrigem nome do país de origem
     * @return int id gerado para o novo fabricante
     */
    public static function inserir(string $nome, string $paisOrigem): int
    {
        $bd = Conexao::obter();

        // Os "?" marcam onde os valores vão entrar. O SQL vai para o banco
        // sem os valores, e eles são enviados depois, separados.
        $sql = 'INSERT INTO fabricante (nome, paisOrigem)
                VALUES (?, ?)';

        $comando = $bd->prepare($sql);

        // "ss": os dois valores são strings (texto), na ordem dos "?".
        $comando->bind_param('ss', $nome, $paisOrigem);
        $comando->execute();

        // id que o AUTO_INCREMENT gerou para este fabricante.
        return $comando->insert_id;
    }

    /**
     * Altera o nome e o país de origem de um fabricante existente.
     *
     * Como no inserir(), se o novo nome já pertencer a OUTRO fabricante,
     * o banco recusa (chave única) com uma mysqli_sql_exception de código 1062.
     *
     * @param int    $id   id do fabricante que será alterado
     * @param string $nome novo nome
     * @param string $paisOrigem novo país de origem
     */
    public static function atualizar(int $id, string $nome, string $paisOrigem): void
    {
        $bd = Conexao::obter();

        // O WHERE é essencial: sem ele, o UPDATE mudaria TODOS os fabricantes.
        $sql = 'UPDATE fabricante
                SET nome = ?, paisOrigem = ?
                WHERE id = ?';

        $comando = $bd->prepare($sql);

        // "ssi": nome (texto), paisOrigem (texto), id (inteiro), na ordem dos "?".
        $comando->bind_param('ssi', $nome, $paisOrigem, $id);
        $comando->execute();
    }

    /**
     * Exclui um fabricante.
     *
     * Se o fabricante estiver em uso, as chaves estrangeiras com ON DELETE RESTRICT impedem a exclusão
     * e o mysqli lança uma mysqli_sql_exception com o código 1451.
     *
     * @param int $id id do fabricante que será excluído
     */
    public static function excluir(int $id): void
    {
        $bd = Conexao::obter();

        // O WHERE é essencial: sem ele, o DELETE apagaria TODOS os fabricantes.
        $sql = 'DELETE FROM fabricante
                WHERE id = ?';

        $comando = $bd->prepare($sql);

        // "i": o id é um inteiro.
        $comando->bind_param('i', $id);
        $comando->execute();
    }
}
