<?php

/**
 * Modelo da tabela "obra_equipamento": os equipamentos usados em cada obra (UC09).
 *
 * É a tabela do relacionamento N:N entre obra e equipamento: uma obra usa
 * vários equipamentos, e um equipamento é usado em várias obras. Cada linha
 * diz QUANTOS de um equipamento foram usados numa obra e POR QUANTO.
 *
 * Colunas: obra_id, equipamento_id, quantidade, valorUnitario
 *
 * Não existe coluna "id": a chave primária é composta, (obra_id, equipamento_id).
 * Por isso um item é identificado sempre pelos DOIS ids, e o mesmo equipamento
 * não pode aparecer duas vezes na mesma obra (o banco recusa com o erro 1062).
 *
 * Regras garantidas pelo banco:
 *   - quantidade > 0 e valorUnitario > 0 (CHECKs, RN05);
 *   - a obra e o equipamento precisam existir (chaves estrangeiras);
 *   - excluir a obra exclui os itens dela (ON DELETE CASCADE, RN03);
 *   - um equipamento usado em alguma obra não pode ser excluído do catálogo (RESTRICT, RN03).
 *
 * RN07: o valorUnitario é o preço cobrado NESTA obra. Ele começa com o preço do
 * catálogo (quem sugere é a tela), mas fica gravado aqui: se o preço do catálogo
 * mudar depois, o valor da obra continua o mesmo.
 *
 * Uso:
 *   $itens = ObraEquipamento::listarDaObra(12);
 *   $item  = ObraEquipamento::buscar(12, 3);
 *   ObraEquipamento::inserir(12, 3, 40, '800.00');
 *   ObraEquipamento::atualizar(12, 3, 42, '800.00');
 *   ObraEquipamento::remover(12, 3);
 */
class ObraEquipamento
{
    /**
     * O SELECT usado no listarDaObra() e no buscar(): o item com os dados do
     * equipamento e os valores calculados.
     *
     * JOINs:
     *   obra_equipamento → equipamento → fabricante  (modelo, tipo, fabricante...)
     *   obra_equipamento → obra                      (data de conclusão, para a garantia)
     *
     * Valores calculados:
     *   valorTotal    quantidade × valor unitário (quanto o item custou na obra);
     *   potenciaTotalW quantidade × potência, em watts (NULL se o equipamento não tem
     *                 potência, como estrutura e cabo);
     *   fimGarantia   data de conclusão da obra + anos de garantia do equipamento (RN10).
     *                 DATE_ADD soma um intervalo a uma data. Obra não concluída
     *                 (dataConclusao NULL) dá NULL: a garantia ainda não começou.
     */
    private const SELECT = 'SELECT obra_equipamento.obra_id,
                                   obra_equipamento.equipamento_id,
                                   obra_equipamento.quantidade,
                                   obra_equipamento.valorUnitario,
                                   equipamento.tipo,
                                   equipamento.modelo,
                                   equipamento.potenciaW,
                                   equipamento.precoAtual,
                                   equipamento.garantiaAnos,
                                   fabricante.nome AS fabricante,
                                   obra_equipamento.quantidade * obra_equipamento.valorUnitario AS valorTotal,
                                   obra_equipamento.quantidade * equipamento.potenciaW AS potenciaTotalW,
                                   DATE_ADD(obra.dataConclusao, INTERVAL equipamento.garantiaAnos YEAR) AS fimGarantia
                            FROM obra_equipamento
                            INNER JOIN equipamento ON equipamento.id = obra_equipamento.equipamento_id
                            INNER JOIN fabricante  ON fabricante.id = equipamento.fabricante_id
                            INNER JOIN obra        ON obra.id = obra_equipamento.obra_id';

    /**
     * Devolve os equipamentos de uma obra.
     *
     * Ordem: pelo tipo, na ordem em que aparecem numa usina (módulos, inversores,
     * microinversores, string box, estrutura, cabo), e depois pelo fabricante e modelo.
     * FIELD(valor, 'a', 'b', ...) devolve a posição do valor na lista (1, 2, ...);
     * ordenar por ela segue a ordem da lista, e não a ordem alfabética.
     *
     * @param int $obraId id da obra
     * @return array lista de itens (vazia se a obra não tem equipamentos); cada um com
     *               'obra_id', 'equipamento_id', 'quantidade', 'valorUnitario', 'tipo',
     *               'modelo', 'potenciaW', 'precoAtual' (preço de HOJE no catálogo),
     *               'garantiaAnos', 'fabricante', 'valorTotal', 'potenciaTotalW' e 'fimGarantia'
     */
    public static function listarDaObra(int $obraId): array
    {
        $bd = Conexao::obter();

        $sql = self::SELECT . "
                WHERE obra_equipamento.obra_id = ?
                ORDER BY FIELD(equipamento.tipo, 'modulo', 'inversor', 'microinversor', 'string_box', 'estrutura', 'cabo'),
                         fabricante.nome,
                         equipamento.modelo";

        $comando = $bd->prepare($sql);
        $comando->bind_param('i', $obraId);
        $comando->execute();

        return $comando->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    /**
     * Busca um item: um equipamento numa obra.
     *
     * @param int $obraId        id da obra
     * @param int $equipamentoId id do equipamento
     * @return array|null o item (as mesmas chaves do listarDaObra()),
     *                    ou null se o equipamento não estiver na obra
     */
    public static function buscar(int $obraId, int $equipamentoId): ?array
    {
        $bd = Conexao::obter();

        // A chave primária tem duas colunas, então o WHERE usa as duas.
        $sql = self::SELECT . '
                WHERE obra_equipamento.obra_id = ?
                  AND obra_equipamento.equipamento_id = ?';

        $comando = $bd->prepare($sql);
        $comando->bind_param('ii', $obraId, $equipamentoId);
        $comando->execute();

        $item = $comando->get_result()->fetch_assoc();

        return $item ?: null;
    }

    /**
     * Registra um equipamento numa obra.
     *
     * Não devolve id: a tabela não tem AUTO_INCREMENT. O item passa a ser
     * identificado pelo par (obra, equipamento) que foi informado.
     *
     * Erros que o banco pode devolver (mysqli_sql_exception):
     *   1062: o equipamento já está nesta obra (chave primária repetida: UC09, E2);
     *   1452: a obra ou o equipamento não existe (fk_obra_equipamento_obra ou
     *         fk_obra_equipamento_equipamento);
     *   4025: quantidade ou valor zero/negativo (CHECKs, RN05).
     *
     * @param int    $obraId        id da obra
     * @param int    $equipamentoId id do equipamento
     * @param int    $quantidade    quantidade instalada (> 0)
     * @param string $valorUnitario valor por unidade, com ponto decimal ('800.00')
     */
    public static function inserir(int $obraId, int $equipamentoId, int $quantidade, string $valorUnitario): void
    {
        $bd = Conexao::obter();

        $sql = 'INSERT INTO obra_equipamento (obra_id, equipamento_id, quantidade, valorUnitario)
                VALUES (?, ?, ?, ?)';

        $comando = $bd->prepare($sql);

        // "iiis": 3 inteiros e o valor como texto (dinheiro não vai como float).
        $comando->bind_param('iiis', $obraId, $equipamentoId, $quantidade, $valorUnitario);
        $comando->execute();
    }

    /**
     * Altera a quantidade e o valor unitário de um equipamento numa obra.
     * (É o que o UC09, E2, sugere quando o equipamento já está na obra.)
     *
     * O par (obra, equipamento) não muda: para trocar de equipamento, remove-se
     * o item e registra-se o outro.
     *
     * Pode devolver o 4025 (quantidade ou valor zero/negativo).
     *
     * @param int    $obraId        id da obra
     * @param int    $equipamentoId id do equipamento
     * @param int    $quantidade    nova quantidade (> 0)
     * @param string $valorUnitario novo valor por unidade, com ponto decimal
     */
    public static function atualizar(int $obraId, int $equipamentoId, int $quantidade, string $valorUnitario): void
    {
        $bd = Conexao::obter();

        $sql = 'UPDATE obra_equipamento
                SET quantidade    = ?,
                    valorUnitario = ?
                WHERE obra_id = ?
                  AND equipamento_id = ?';

        $comando = $bd->prepare($sql);

        // Primeiro os valores do SET, depois os dois ids do WHERE.
        $comando->bind_param('isii', $quantidade, $valorUnitario, $obraId, $equipamentoId);
        $comando->execute();
    }

    /**
     * Remove um equipamento de uma obra (UC09, A1).
     *
     * Só apaga o REGISTRO na obra: o equipamento continua no catálogo.
     * Nenhuma tabela aponta para obra_equipamento, então não há o erro 1451.
     *
     * @param int $obraId        id da obra
     * @param int $equipamentoId id do equipamento
     */
    public static function remover(int $obraId, int $equipamentoId): void
    {
        $bd = Conexao::obter();

        // As DUAS condições são essenciais: só com a obra, o DELETE apagaria todos
        // os equipamentos dela; só com o equipamento, apagaria ele de todas as obras.
        $sql = 'DELETE FROM obra_equipamento
                WHERE obra_id = ?
                  AND equipamento_id = ?';

        $comando = $bd->prepare($sql);
        $comando->bind_param('ii', $obraId, $equipamentoId);
        $comando->execute();
    }
}
