<?php

/**
 * Modelo da tabela "concessionaria": todo o SQL das concessionárias fica aqui.
 *
 * Colunas: id, nome, sigla, uf
 * Regra: não pode haver duas concessionárias com a mesma sigla
 * (chave única uk_concessionaria_sigla).
 *
 * Uso:
 *   $concessionarias = Concessionaria::listar();
 *   $concessionaria  = Concessionaria::buscar(3);
 *   $id              = Concessionaria::inserir('RGE Sul', 'RGE', 'RS');
 *   Concessionaria::atualizar(3, 'RGE Sul Distribuidora', 'RGE', 'RS');
 *   Concessionaria::excluir(3);
 */
class Concessionaria
{
    /**
     * Devolve as concessionárias, ordenadas por nome.
     *
     * Com $busca, traz só as concessionárias cujo nome OU sigla contém o texto,
     * em qualquer posição. A collation das colunas (utf8mb4_unicode_ci) ignora
     * maiúsculas e acentos: "cemig" encontra "Cemig Distribuição" e "enel"
     * encontra a sigla "ENEL-SP".
     *
     * @param string $busca parte do nome ou da sigla para filtrar; vazio traz todas
     * @return array lista de concessionárias; cada uma é um array com
     *               as chaves 'id', 'nome', 'sigla' e 'uf'
     */
    public static function listar(string $busca = ''): array
    {
        $bd = Conexao::obter();

        // Dois "?": o mesmo texto é procurado no nome e na sigla.
        $sql = 'SELECT id, nome, sigla, uf
                FROM concessionaria
                WHERE nome LIKE ? OR sigla LIKE ?
                ORDER BY nome';

        // No LIKE, % quer dizer "qualquer texto" e _ quer dizer "qualquer letra".
        // addcslashes põe uma \ antes desses símbolos se o usuário digitá-los,
        // para serem procurados como texto comum.
        // Os % das pontas: o texto pode estar no começo, no meio ou no fim.
        // Busca vazia vira '%', que traz todas as concessionárias.
        $padrao = '%' . addcslashes($busca, '%_\\') . '%';

        $comando = $bd->prepare($sql);

        // "ss": um valor para cada "?" (o mesmo padrão nos dois).
        $comando->bind_param('ss', $padrao, $padrao);
        $comando->execute();

        return $comando->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    /**
     * Busca uma concessionária pelo id.
     *
     * @param int $id id da concessionária
     * @return array|null a concessionária (chaves 'id', 'nome', 'sigla' e 'uf'),
     *                    ou null se não existir concessionária com esse id
     */
    public static function buscar(int $id): ?array
    {
        $bd = Conexao::obter();

        $sql = 'SELECT id, nome, sigla, uf
                FROM concessionaria
                WHERE id = ?';

        $comando = $bd->prepare($sql);

        // "i": o valor é um inteiro.
        $comando->bind_param('i', $id);
        $comando->execute();

        // O resultado do SELECT, para ler as linhas como no listar().
        $resultado = $comando->get_result();

        // fetch_assoc: lê UMA linha. Sem linha (id não existe), vem null.
        $concessionaria = $resultado->fetch_assoc();

        return $concessionaria ?: null;
    }

    /**
     * Cadastra uma concessionária nova.
     *
     * Se já existir uma concessionária com a mesma sigla, o banco recusa
     * (chave única) e o mysqli lança uma mysqli_sql_exception com o código 1062.
     *
     * @param string $nome  nome da concessionária
     * @param string $sigla sigla (ex.: 'CEMIG-D'), única
     * @param string $uf    sigla do estado, com 2 letras (ex.: 'MG')
     * @return int id gerado para a concessionária nova
     */
    public static function inserir(string $nome, string $sigla, string $uf): int
    {
        $bd = Conexao::obter();

        // Os "?" marcam onde os valores vão entrar. O SQL vai para o banco
        // sem os valores, e eles são enviados depois, separados.
        $sql = 'INSERT INTO concessionaria (nome, sigla, uf)
                VALUES (?, ?, ?)';

        $comando = $bd->prepare($sql);

        // "sss": os três valores são strings (texto), na ordem dos "?".
        $comando->bind_param('sss', $nome, $sigla, $uf);
        $comando->execute();

        // id que o AUTO_INCREMENT gerou para esta concessionária.
        return $comando->insert_id;
    }

    /**
     * Altera o nome, a sigla e a UF de uma concessionária existente.
     *
     * Como no inserir(), se a nova sigla já pertencer a OUTRA concessionária,
     * o banco recusa (chave única) com uma mysqli_sql_exception de código 1062.
     *
     * @param int    $id    id da concessionária que será alterada
     * @param string $nome  novo nome
     * @param string $sigla nova sigla
     * @param string $uf    nova sigla do estado
     */
    public static function atualizar(int $id, string $nome, string $sigla, string $uf): void
    {
        $bd = Conexao::obter();

        // O WHERE é essencial: sem ele, o UPDATE mudaria TODAS as concessionárias.
        $sql = 'UPDATE concessionaria
                SET nome = ?, sigla = ?, uf = ?
                WHERE id = ?';

        $comando = $bd->prepare($sql);

        // "sssi": nome, sigla e uf (texto), id (inteiro), na ordem dos "?".
        $comando->bind_param('sssi', $nome, $sigla, $uf, $id);
        $comando->execute();
    }

    /**
     * Exclui uma concessionária.
     *
     * Se a concessionária estiver em uso (alguma obra está ligada a ela),
     * a chave estrangeira fk_obra_concessionaria, com ON DELETE RESTRICT,
     * impede a exclusão e o mysqli lança uma mysqli_sql_exception com o código 1451.
     *
     * @param int $id id da concessionária que será excluída
     */
    public static function excluir(int $id): void
    {
        $bd = Conexao::obter();

        // O WHERE é essencial: sem ele, o DELETE apagaria TODAS as concessionárias.
        $sql = 'DELETE FROM concessionaria
                WHERE id = ?';

        $comando = $bd->prepare($sql);

        // "i": o id é um inteiro.
        $comando->bind_param('i', $id);
        $comando->execute();
    }
}
