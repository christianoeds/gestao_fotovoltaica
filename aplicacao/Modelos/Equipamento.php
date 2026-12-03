<?php

/**
 * Modelo da tabela "equipamento": todo o SQL dos equipamentos fica aqui.
 *
 * Colunas: id, fabricante_id, tipo, modelo, potenciaW, precoAtual, garantiaAnos
 *
 * Regras garantidas pelo banco:
 *   - fabricante_id precisa existir em "fabricante" (chave estrangeira);
 *   - tipo só aceita os valores de TIPOS (CHECK ck_equipamento_tipo);
 *   - potenciaW pode ficar vazia (NULL), mas se tiver valor precisa ser > 0;
 *   - precoAtual > 0 e garantiaAnos >= 0 (CHECKs).
 *
 * Uso:
 *   $equipamentos = Equipamento::listar();
 *   $equipamento  = Equipamento::buscar(3);
 *   $id           = Equipamento::inserir(1, 'modulo', 'HiKu6 CS6W-550MS', 550, '850.00', 12);
 *   Equipamento::atualizar(3, 1, 'modulo', 'HiKu6 CS6W-550MS', 550, '899.90', 12);
 *   Equipamento::excluir(3);
 */
class Equipamento
{
    /**
     * Tipos aceitos pelo CHECK da coluna "tipo": valor gravado => texto para a tela.
     * Usada na lista do formulário, na tabela e na validação do controlador.
     */
    public const TIPOS = [
        'modulo'        => 'Módulo',
        'inversor'      => 'Inversor',
        'microinversor' => 'Microinversor',
        'estrutura'     => 'Estrutura',
        'string_box'    => 'String box',
        'cabo'          => 'Cabo',
    ];

    /**
     * Devolve os equipamentos com o nome do fabricante, ordenados por tipo,
     * fabricante e modelo.
     *
     * Com $busca, traz só os equipamentos cujo modelo OU fabricante contém o texto,
     * em qualquer posição (ignorando maiúsculas e acentos): "trina" encontra os
     * módulos da Trina Solar e "sunny" encontra os inversores Sunny Boy e Sunny Tripower.
     *
     * @param string $busca parte do modelo ou do nome do fabricante; vazio traz todos
     * @return array lista de equipamentos; cada um é um array com as chaves
     *               'id', 'fabricante_id', 'fabricante', 'tipo', 'modelo',
     *               'potenciaW', 'precoAtual' e 'garantiaAnos'
     */
    public static function listar(string $busca = ''): array
    {
        $bd = Conexao::obter();

        // JOIN: junta cada equipamento com a linha do seu fabricante, para trazer
        // o nome dele (a tabela equipamento só guarda o fabricante_id).
        $sql = 'SELECT equipamento.id,
                    equipamento.fabricante_id,
                    fabricante.nome AS fabricante,
                    equipamento.tipo,
                    equipamento.modelo,
                    equipamento.potenciaW,
                    equipamento.precoAtual,
                    equipamento.garantiaAnos
                FROM equipamento
                INNER JOIN fabricante ON fabricante.id = equipamento.fabricante_id
                WHERE equipamento.modelo LIKE ? OR fabricante.nome LIKE ?
                ORDER BY equipamento.tipo, fabricante.nome, equipamento.modelo';

        // No LIKE, % quer dizer "qualquer texto" e _ quer dizer "qualquer letra".
        // addcslashes põe uma \ antes desses símbolos se o usuário digitá-los,
        // para serem procurados como texto comum.
        // Busca vazia vira '%', que traz todos os equipamentos.
        $padrao = '%' . addcslashes($busca, '%_\\') . '%';

        $comando = $bd->prepare($sql);

        // "ss": um valor para cada "?" (o mesmo padrão no modelo e no fabricante).
        $comando->bind_param('ss', $padrao, $padrao);
        $comando->execute();

        return $comando->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    /**
     * Busca um equipamento pelo id, com o nome do fabricante.
     *
     * @param int $id id do equipamento
     * @return array|null o equipamento (as mesmas chaves do listar()),
     *                    ou null se não existir equipamento com esse id
     */
    public static function buscar(int $id): ?array
    {
        $bd = Conexao::obter();

        $sql = 'SELECT equipamento.id, 
                    equipamento.fabricante_id, 
                    fabricante.nome AS fabricante, 
                    equipamento.tipo, 
                    equipamento.modelo,
                    equipamento.potenciaW, 
                    equipamento.precoAtual, 
                    equipamento.garantiaAnos
                FROM equipamento
                INNER JOIN fabricante ON fabricante.id = equipamento.fabricante_id
                WHERE equipamento.id = ?';

        $comando = $bd->prepare($sql);

        // "i": o valor é um inteiro.
        $comando->bind_param('i', $id);
        $comando->execute();

        // fetch_assoc: lê UMA linha. Sem linha (id não existe), vem null.
        $equipamento = $comando->get_result()->fetch_assoc();

        return $equipamento ?: null;
    }

    /**
     * Cadastra um equipamento novo.
     *
     * Erros que o banco pode devolver (mysqli_sql_exception):
     *   1452: o fabricante_id não existe (a chave estrangeira recusou);
     *   4025: algum CHECK recusou (tipo inválido, potência, preço ou garantia fora da regra).
     * O controlador valida antes, então esses erros são só a última barreira.
     *
     * @param int         $fabricanteId id do fabricante
     * @param string      $tipo         uma das chaves de TIPOS (ex.: 'modulo')
     * @param string      $modelo       modelo do equipamento
     * @param int|null    $potenciaW    potência em watts, ou null se não se aplica (ex.: estrutura)
     * @param string      $precoAtual   preço com ponto decimal (ex.: '850.00')
     * @param int         $garantiaAnos garantia em anos
     * @return int id gerado para o equipamento novo
     */
    public static function inserir(
        int $fabricanteId,
        string $tipo,
        string $modelo,
        ?int $potenciaW,
        string $precoAtual,
        int $garantiaAnos
    ): int {
        $bd = Conexao::obter();

        $sql = 'INSERT INTO equipamento
                    (fabricante_id, tipo, modelo, potenciaW, precoAtual, garantiaAnos)
                VALUES (?, ?, ?, ?, ?, ?)';

        $comando = $bd->prepare($sql);

        // "issisi", na ordem dos "?":
        //   i fabricante_id, s tipo, s modelo, i potenciaW, s precoAtual, i garantiaAnos.
        // potenciaW null: o mysqli envia NULL para o banco.
        // precoAtual vai como texto ("s"), não como número decimal do PHP ("d"):
        // o float do PHP é aproximado (0.1 + 0.2 = 0.30000000000000004) e dinheiro
        // precisa ser exato. O banco converte o texto '850.00' para DECIMAL(10,2).
        $comando->bind_param('issisi', $fabricanteId, $tipo, $modelo, $potenciaW, $precoAtual, $garantiaAnos);
        $comando->execute();

        // id que o AUTO_INCREMENT gerou para este equipamento.
        return $comando->insert_id;
    }

    /**
     * Altera todos os dados de um equipamento existente.
     *
     * Pode devolver os mesmos erros do inserir() (1452 e 4025).
     * O preço alterado aqui é o preço ATUAL do catálogo: o valor cobrado em cada
     * obra fica guardado em obra_equipamento.valorUnitario e não muda (RN07).
     *
     * @param int         $id           id do equipamento que será alterado
     * @param int         $fabricanteId id do fabricante
     * @param string      $tipo         uma das chaves de TIPOS
     * @param string      $modelo       modelo
     * @param int|null    $potenciaW    potência em watts, ou null
     * @param string      $precoAtual   preço com ponto decimal (ex.: '899.90')
     * @param int         $garantiaAnos garantia em anos
     */
    public static function atualizar(
        int $id,
        int $fabricanteId,
        string $tipo,
        string $modelo,
        ?int $potenciaW,
        string $precoAtual,
        int $garantiaAnos
    ): void {
        $bd = Conexao::obter();

        // O WHERE é essencial: sem ele, o UPDATE mudaria TODOS os equipamentos.
        $sql = 'UPDATE equipamento
                SET fabricante_id = ?, tipo = ?, modelo = ?,
                    potenciaW = ?, precoAtual = ?, garantiaAnos = ?
                WHERE id = ?';

        $comando = $bd->prepare($sql);

        // "issisii": os mesmos tipos do inserir() e, no fim, o id (inteiro) do WHERE.
        $comando->bind_param('issisii', $fabricanteId, $tipo, $modelo, $potenciaW, $precoAtual, $garantiaAnos, $id);
        $comando->execute();
    }

    /**
     * Exclui um equipamento.
     *
     * Se o equipamento já foi usado em alguma obra, a chave estrangeira
     * fk_obra_equipamento_equipamento, com ON DELETE RESTRICT, impede a exclusão
     * e o mysqli lança uma mysqli_sql_exception com o código 1451.
     *
     * @param int $id id do equipamento que será excluído
     */
    public static function excluir(int $id): void
    {
        $bd = Conexao::obter();

        // O WHERE é essencial: sem ele, o DELETE apagaria TODOS os equipamentos.
        $sql = 'DELETE FROM equipamento
                WHERE id = ?';

        $comando = $bd->prepare($sql);

        // "i": o id é um inteiro.
        $comando->bind_param('i', $id);
        $comando->execute();
    }
}
