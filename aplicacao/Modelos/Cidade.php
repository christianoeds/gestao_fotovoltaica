<?php

/**
 * Modelo da tabela "cidade": todo o SQL das cidades fica aqui.
 *
 * Colunas: id, nome, uf
 * Regra: não pode haver duas cidades com o mesmo nome na mesma UF
 * (chave única uk_cidade_nome_uf).
 *
 * Uso:
 *   $cidades = Cidade::listar();
 *   $cidade  = Cidade::buscar(3);
 *   $id      = Cidade::inserir('Divinópolis', 'MG');
 *   Cidade::atualizar(3, 'Goiânia', 'GO');
 *   Cidade::excluir(3);
 */
class Cidade
{
    /**
     * Siglas dos 27 estados (26 estados + Distrito Federal).
     * Usada na lista do formulário e na validação do controlador.
     */
    public const UFS = [
        'AC', 'AL', 'AM', 'AP', 'BA', 'CE', 'DF', 'ES', 'GO',
        'MA', 'MG', 'MS', 'MT', 'PA', 'PB', 'PE', 'PI', 'PR',
        'RJ', 'RN', 'RO', 'RR', 'RS', 'SC', 'SE', 'SP', 'TO',
    ];

    /**
     * Devolve as cidades, ordenadas por UF e depois por nome.
     *
     * Com $busca, traz só as cidades cujo nome contém o texto, em qualquer
     * posição. A collation da coluna (utf8mb4_unicode_ci) ignora maiúsculas
     * e acentos: "sao" encontra "São Paulo".
     *
     * @param string $busca parte do nome para filtrar; vazio traz todas
     * @return array lista de cidades; cada uma é um array com
     *               as chaves 'id', 'nome' e 'uf'
     */
    public static function listar(string $busca = ''): array
    {
        $bd = Conexao::obter();

        $sql = 'SELECT id, nome, uf
                FROM cidade
                WHERE nome LIKE ?
                ORDER BY uf, nome';

        // No LIKE, % quer dizer "qualquer texto" e _ quer dizer "qualquer letra".
        // addcslashes põe uma \ antes desses símbolos se o usuário digitá-los,
        // para serem procurados como texto comum.
        // Os % das pontas: o texto pode estar no começo, no meio ou no fim do nome.
        // Busca vazia vira '%', que traz todas as cidades.
        $padrao = '%' . addcslashes($busca, '%_\\') . '%';

        $comando = $bd->prepare($sql);
        $comando->bind_param('s', $padrao);
        $comando->execute();

        return $comando->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    /**
     * Busca uma cidade pelo id.
     *
     * @param int $id id da cidade
     * @return array|null a cidade (chaves 'id', 'nome' e 'uf'),
     *                    ou null se não existir cidade com esse id
     */
    public static function buscar(int $id): ?array
    {
        $bd = Conexao::obter();

        $sql = 'SELECT id, nome, uf
                FROM cidade
                WHERE id = ?';

        $comando = $bd->prepare($sql);

        // "i": o valor é um inteiro.
        $comando->bind_param('i', $id);
        $comando->execute();

        // O resultado do SELECT, para ler as linhas como no listar().
        $resultado = $comando->get_result();

        // fetch_assoc: lê UMA linha. Sem linha (id não existe), vem null.
        $cidade = $resultado->fetch_assoc();

        return $cidade ?: null;
    }

    /**
     * Cadastra uma cidade nova.
     *
     * Se já existir uma cidade com o mesmo nome na mesma UF, o banco recusa
     * (chave única) e o mysqli lança uma mysqli_sql_exception com o código 1062.
     *
     * @param string $nome nome da cidade
     * @param string $uf   sigla do estado, com 2 letras (ex.: 'MG')
     * @return int id gerado para a cidade nova
     */
    public static function inserir(string $nome, string $uf): int
    {
        $bd = Conexao::obter();

        // Os "?" marcam onde os valores vão entrar. O SQL vai para o banco
        // sem os valores, e eles são enviados depois, separados.
        $sql = 'INSERT INTO cidade (nome, uf)
                VALUES (?, ?)';

        $comando = $bd->prepare($sql);

        // "ss": os dois valores são strings (texto), na ordem dos "?".
        $comando->bind_param('ss', $nome, $uf);
        $comando->execute();

        // id que o AUTO_INCREMENT gerou para esta cidade.
        return $comando->insert_id;
    }

    /**
     * Altera o nome e a UF de uma cidade existente.
     *
     * Como no inserir(), se o novo nome + UF já pertencer a OUTRA cidade,
     * o banco recusa (chave única) com uma mysqli_sql_exception de código 1062.
     *
     * @param int    $id   id da cidade que será alterada
     * @param string $nome novo nome
     * @param string $uf   nova sigla do estado
     */
    public static function atualizar(int $id, string $nome, string $uf): void
    {
        $bd = Conexao::obter();

        // O WHERE é essencial: sem ele, o UPDATE mudaria TODAS as cidades.
        $sql = 'UPDATE cidade
                SET nome = ?, uf = ?
                WHERE id = ?';

        $comando = $bd->prepare($sql);

        // "ssi": nome (texto), uf (texto), id (inteiro), na ordem dos "?".
        $comando->bind_param('ssi', $nome, $uf, $id);
        $comando->execute();
    }

    /**
     * Exclui uma cidade.
     *
     * Se a cidade estiver em uso (alguma pessoa mora nela ou alguma obra fica
     * nela), as chaves estrangeiras com ON DELETE RESTRICT impedem a exclusão
     * e o mysqli lança uma mysqli_sql_exception com o código 1451.
     *
     * @param int $id id da cidade que será excluída
     */
    public static function excluir(int $id): void
    {
        $bd = Conexao::obter();

        // O WHERE é essencial: sem ele, o DELETE apagaria TODAS as cidades.
        $sql = 'DELETE FROM cidade
                WHERE id = ?';

        $comando = $bd->prepare($sql);

        // "i": o id é um inteiro.
        $comando->bind_param('i', $id);
        $comando->execute();
    }
}
