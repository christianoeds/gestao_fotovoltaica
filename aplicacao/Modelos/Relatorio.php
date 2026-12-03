<?php

/**
 * Modelo dos relatórios (UC11): as 12 consultas do banco_de_dados/03_consultas.sql,
 * uma função para cada requisito, de RF11 a RF22.
 *
 * Diferente dos outros modelos, este não corresponde a uma tabela: só consulta
 * (não grava nada) e junta várias tabelas em cada relatório.
 *
 * Cada função devolve a lista de linhas do resultado; cada linha é um array cujas
 * chaves são os nomes (ou apelidos, AS) das colunas do SELECT. Sem resultado,
 * a lista vem vazia ([]), nunca null.
 *
 * Duas formas de executar:
 *   - SQL fixo, sem nada vindo do usuário: query(). Atenção: com query(), o mysqli
 *     devolve os números como texto ("7", "5.50");
 *   - SQL com valor informado pelo usuário (RF16 e RF19, UC11 A1): prepare() com "?"
 *     e bind_param(), que impede a injeção de SQL. Com get_result(), os números
 *     inteiros vêm como número (7).
 *
 * Os números de dias e as datas usam a data de hoje (CURDATE()), então o resultado
 * de alguns relatórios muda de um dia para o outro.
 *
 * Uso:
 *   $obras           = Relatorio::listarObras();
 *   $concessionarias = Relatorio::listarConcessionariasPorQtdeObras(2);
 *   $garantias       = Relatorio::garantiasAVencer(6);
 */
class Relatorio
{
    /**
     * Consulta 01 (junção) - RF11.
     * Lista as obras com o nome do cliente, do engenheiro responsável, da
     * concessionária e da cidade da instalação, da obra mais nova para a mais antiga.
     *
     * A tabela pessoa entra duas vezes (cliente e engenheiro são pessoas), cada uma
     * com um apelido: pc (pessoa do cliente) e pe (pessoa do engenheiro).
     *
     * @return array linhas com as chaves 'id', 'dataContrato', 'valorContrato',
     *               'cliente', 'engenheiro', 'concessionaria', 'cidade' e 'estado' (UF)
     */
    public static function listarObras(): array
    {
        $bd = Conexao::obter();
        $sql = 'SELECT obra.id,
                   obra.dataContrato,
                   obra.valorContrato,
                   pc.nome AS cliente,
                   pe.nome AS engenheiro,
                   concessionaria.nome AS concessionaria,
                   cidade.nome AS cidade,
                   cidade.uf AS estado
            FROM obra
            INNER JOIN cliente          ON obra.cliente_id = cliente.id
            INNER JOIN engenheiro       ON obra.engenheiro_id = engenheiro.id
            INNER JOIN pessoa AS pc       ON cliente.pessoa_id = pc.id
            INNER JOIN pessoa AS pe       ON engenheiro.pessoa_id = pe.id
            INNER JOIN concessionaria   ON obra.concessionaria_id = concessionaria.id
            INNER JOIN cidade           ON obra.cidade_id = cidade.id
            ORDER BY obra.id DESC';

        $retorno = $bd->query($sql);
        return $retorno->fetch_all(MYSQLI_ASSOC);
    }

    /**
     * Consulta 02 (junção) - RF12.
     * Lista os equipamentos instalados em cada obra, com o fabricante, a quantidade,
     * o valor unitário cobrado na obra e o total do item (quantidade × valor unitário).
     *
     * Ordem: pela obra e, dentro de cada obra, pelo tipo na ordem em que aparece numa
     * usina (módulos, inversores, microinversores, string box, estrutura, cabo), depois
     * pelo fabricante e pelo modelo. É a mesma ordem da tela de equipamentos da obra
     * (ObraEquipamento::listarDaObra). FIELD(valor, 'a', 'b', ...) devolve a posição
     * do valor na lista; ordenar por ela segue a lista, e não a ordem alfabética.
     *
     * @return array linhas com as chaves 'obra_id', 'tipo' (valor do banco, ex.: 'modulo';
     *               o texto para a tela está em Equipamento::TIPOS), 'modelo', 'fabricante',
     *               'quantidade', 'valorUnitario' e 'total'
     */
    public static function listarEquipamentosInstalados(): array
    {
        $bd = Conexao::obter();
        $sql = "SELECT
                    obra_equipamento.obra_id,
                    equipamento.tipo,
                    equipamento.modelo,
                    fabricante.nome AS fabricante,
                    obra_equipamento.quantidade,
                    obra_equipamento.valorUnitario,
                    obra_equipamento.valorUnitario * obra_equipamento.quantidade AS total
                FROM obra_equipamento
                INNER JOIN equipamento ON obra_equipamento.equipamento_id = equipamento.id
                INNER JOIN fabricante  ON equipamento.fabricante_id = fabricante.id
                ORDER BY obra_equipamento.obra_id,
                         FIELD(equipamento.tipo, 'modulo', 'inversor', 'microinversor', 'string_box', 'estrutura', 'cabo'),
                         fabricante.nome,
                         equipamento.modelo";

        $retorno = $bd->query($sql);
        return $retorno->fetch_all(MYSQLI_ASSOC);
    }

    /**
     * Consulta 03 (junção) - RF13.
     * Lista os clientes com o CPF ou CNPJ, o tipo e a cidade/UF onde moram,
     * em ordem alfabética.
     *
     * O tipo não é guardado no banco: o IF deduz pelo tamanho do documento
     * (RN01: 11 dígitos = CPF, pessoa física; 14 = CNPJ, pessoa jurídica).
     *
     * @return array linhas com as chaves 'cliente', 'documento' (só números; na tela,
     *               Formato::cpfCnpj()), 'tipo' ('Pessoa Física' ou 'Pessoa Jurídica'),
     *               'cidade' e 'estado' (UF)
     */
    public static function listarClientes(): array
    {
        $bd = Conexao::obter();
        $sql = "SELECT pessoa.nome     AS cliente,
                       cliente.cpfCnpj AS documento,
                       IF(CHAR_LENGTH(cliente.cpfCnpj) = 11, 'Pessoa Física', 'Pessoa Jurídica') AS tipo,
                       cidade.nome     AS cidade,
                       cidade.uf       AS estado
                FROM cliente
                INNER JOIN pessoa   ON cliente.pessoa_id = pessoa.id
                INNER JOIN cidade ON pessoa.cidade_id = cidade.id
                ORDER BY cliente";

        $retorno = $bd->query($sql);
        return $retorno->fetch_all(MYSQLI_ASSOC);
    }

    /**
     * Consulta 04 (agrupamento) - RF14.
     * Mostra a potência instalada (kWp) por engenheiro: a soma de quantidade × potência
     * dos módulos das obras CONCLUÍDAS pelas quais ele é responsável, ÷ 1000 (RN08).
     * Do engenheiro com mais potência para o com menos.
     *
     * Engenheiros sem obra concluída com módulos não aparecem (INNER JOIN).
     *
     * @return array linhas com as chaves 'engenheiro' e 'potenciaInstalada' (kWp, 2 casas)
     */
    public static function potInstaladaPorEngenheiro(): array
    {
        $bd = Conexao::obter();
        $sql = "SELECT pessoa.nome AS engenheiro,
                       ROUND(SUM(equipamento.potenciaW/1000 * obra_equipamento.quantidade),2) AS potenciaInstalada
                FROM pessoa
                INNER JOIN engenheiro       ON engenheiro.pessoa_id = pessoa.id
                INNER JOIN obra             ON obra.engenheiro_id = engenheiro.id
                INNER JOIN obra_equipamento ON obra_equipamento.obra_id = obra.id
                INNER JOIN equipamento      ON obra_equipamento.equipamento_id = equipamento.id
                WHERE (equipamento.tipo = 'modulo' AND obra.dataConclusao IS NOT NULL)
                GROUP BY pessoa.id, pessoa.nome
                ORDER BY potenciaInstalada DESC";

        $retorno = $bd->query($sql);
        return $retorno->fetch_all(MYSQLI_ASSOC);
    }

    /**
     * Consulta 05 (agrupamento) - RF15.
     * Mostra, para cada mês, quantas obras foram contratadas e o valor total vendido
     * (soma dos valores de contrato), em ordem cronológica.
     *
     * O GROUP BY usa o mês E o ano: assim, janeiro de 2022 e janeiro de 2025 ficam
     * em linhas separadas. Meses sem venda não aparecem.
     *
     * @return array linhas com as chaves 'quantidade', 'valorTotal', 'mes' (1 a 12) e 'ano'
     */
    public static function obrasPorMes(): array
    {
        $bd = Conexao::obter();
        $sql = "SELECT COUNT(obra.id) as quantidade,
                       SUM(obra.valorContrato) as valorTotal,
                       MONTH(obra.dataContrato) as mes,
                       YEAR(obra.dataContrato) as ano
                FROM obra
                GROUP BY mes, ano
                ORDER BY ano, mes";

        $retorno = $bd->query($sql);
        return $retorno->fetch_all(MYSQLI_ASSOC);
    }

    /**
     * Consulta 06 (agrupamento com HAVING) - RF16.
     * Lista as concessionárias com MAIS DE $qtdeObras obras, da que tem mais obras
     * para a que tem menos.
     *
     * O filtro fica no HAVING (e não no WHERE) porque depende da contagem, que só
     * existe depois do agrupamento.
     *
     * @param int $qtdeObras quantidade de obras informada pelo usuário (UC11, A1);
     *                       com 2, traz as concessionárias com 3 obras ou mais
     * @return array linhas com as chaves 'nome', 'sigla' e 'qtdeObras'
     */
    public static function listarConcessionariasPorQtdeObras(int $qtdeObras): array
    {
        $bd = Conexao::obter();
        $sql = "SELECT concessionaria.nome, concessionaria.sigla, COUNT(obra.concessionaria_id) AS qtdeObras
                FROM concessionaria
                INNER JOIN obra ON concessionaria.id = obra.concessionaria_id
                GROUP BY concessionaria.nome, concessionaria.sigla
                HAVING COUNT(obra.concessionaria_id) > ?
                ORDER BY qtdeObras DESC, concessionaria.sigla";

        // Valor do usuário: prepare() com "?" e bind_param(), nunca colado no SQL.
        // "i": o valor é um inteiro.
        $comando = $bd->prepare($sql);
        $comando->bind_param('i', $qtdeObras);
        $comando->execute();

        return $comando->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    /**
     * Consulta 07 (função de data) - RF17.
     * Mostra quantos dias cada obra levou para ser homologada (RN09): a diferença
     * entre a data de aprovação e a de protocolo. Obras ainda não aprovadas ficam
     * de fora. Da homologação mais demorada para a mais rápida.
     *
     * DATEDIFF(a, b) devolve quantos dias a data a está depois da data b.
     *
     * @return array linhas com as chaves 'obra' (número), 'sigla' (da concessionária),
     *               'dataProtocolo', 'dataAprovacao' e 'tempoAprovacao' (dias)
     */
    public static function tempoHomologacao(): array
    {
        $bd = Conexao::obter();
        $sql = "SELECT obra.id AS obra,
                       concessionaria.sigla,
                       obra.dataProtocolo,
                       obra.dataAprovacao,
                       DATEDIFF(obra.dataAprovacao, obra.dataProtocolo) AS tempoAprovacao
                FROM concessionaria
                INNER JOIN obra ON concessionaria.id = obra.concessionaria_id
                WHERE (obra.dataAprovacao IS NOT NULL)
                ORDER BY tempoAprovacao DESC, obra.dataProtocolo";

        $retorno = $bd->query($sql);
        return $retorno->fetch_all(MYSQLI_ASSOC);
    }

    /**
     * Consulta 08 (função de data) - RF18.
     * Lista as obras atrasadas (RN11): não concluídas e com a data prevista já
     * passada. Da obra mais atrasada para a menos.
     *
     * CURDATE() é a data de hoje: o resultado muda de um dia para o outro.
     *
     * @return array linhas com as chaves 'obra' (número), 'cliente', 'dataPrevista'
     *               e 'tempoAtraso' (dias desde a data prevista)
     */
    public static function obrasAtrasadas(): array
    {
        $bd = Conexao::obter();
        $sql = "SELECT obra.id AS obra,
                       pessoa.nome AS cliente,
                       obra.dataPrevista,
                       DATEDIFF(CURDATE(), obra.dataPrevista) AS tempoAtraso
                FROM obra
                INNER JOIN cliente ON obra.cliente_id = cliente.id
                INNER JOIN pessoa  ON cliente.pessoa_id = pessoa.id
                WHERE (DATEDIFF(CURDATE(), obra.dataPrevista) > 0 AND obra.dataConclusao IS NULL)
                ORDER BY tempoAtraso DESC";

        $retorno = $bd->query($sql);
        return $retorno->fetch_all(MYSQLI_ASSOC);
    }

    /**
     * Consulta 09 (função de data) - RF19.
     * Lista os equipamentos instalados cuja garantia vence nos próximos $meses meses.
     * A garantia começa na conclusão da obra e dura os anos de garantia do
     * equipamento (RN10). Da garantia que vence primeiro para a que vence por último.
     *
     * DATE_ADD(data, INTERVAL n YEAR/MONTH) soma anos ou meses a uma data.
     *
     * @param int $meses quantidade de meses informada pelo usuário (UC11, A1)
     * @return array linhas com as chaves 'obra' (número), 'cliente', 'tipoEquipamento',
     *               'modeloEquipamento', 'dataConclusao', 'fimGarantia' e 'diasRestantes'
     */
    public static function garantiasAVencer(int $meses): array
    {
        $bd = Conexao::obter();
        $sql = "SELECT obra.id AS obra,
                       pessoa.nome AS cliente,
                       equipamento.tipo AS tipoEquipamento,
                       equipamento.modelo AS modeloEquipamento,
                       obra.dataConclusao,
                       DATE_ADD(obra.dataConclusao, INTERVAL equipamento.garantiaAnos YEAR) AS fimGarantia,
                       DATEDIFF(DATE_ADD(obra.dataConclusao, INTERVAL equipamento.garantiaAnos YEAR), CURDATE()) AS diasRestantes
                FROM equipamento
                INNER JOIN obra_equipamento ON obra_equipamento.equipamento_id = equipamento.id
                INNER JOIN obra             ON obra_equipamento.obra_id = obra.id
                INNER JOIN cliente          ON obra.cliente_id = cliente.id
                INNER JOIN pessoa           ON cliente.pessoa_id = pessoa.id
                WHERE (obra.dataConclusao IS NOT NULL)
                  AND (DATE_ADD(obra.dataConclusao, INTERVAL equipamento.garantiaAnos YEAR)
                       BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL ? MONTH))
                ORDER BY fimGarantia";

        // O "?" fica dentro do INTERVAL: o número de meses vem do usuário.
        $comando = $bd->prepare($sql);
        $comando->bind_param('i', $meses);
        $comando->execute();

        return $comando->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    /**
     * Consulta 10 (aninhada) - RF20.
     * Lista as obras com valor de contrato acima da média de todas as obras.
     * Da obra de maior valor para a de menor.
     *
     * A média vem de uma subconsulta no WHERE: o banco calcula a média primeiro
     * e compara cada obra com ela.
     *
     * @return array linhas com as chaves 'numObra', 'cliente', 'dataContrato' e 'valorContrato'
     */
    public static function obrasAcimaDaMedia(): array
    {
        $bd = Conexao::obter();
        $sql = "SELECT obra.id AS numObra,
                       pessoa.nome AS cliente,
                       obra.dataContrato,
                       obra.valorContrato
                FROM obra
                INNER JOIN cliente ON obra.cliente_id = cliente.id
                INNER JOIN pessoa  ON cliente.pessoa_id = pessoa.id
                WHERE (obra.valorContrato > (SELECT AVG(obra.valorContrato) FROM obra))
                ORDER BY obra.valorContrato DESC";

        $retorno = $bd->query($sql);
        return $retorno->fetch_all(MYSQLI_ASSOC);
    }

    /**
     * Consulta 11 (aninhada) - RF21.
     * Lista os equipamentos do catálogo que nunca foram usados em nenhuma obra.
     *
     * A subconsulta traz os ids dos equipamentos que aparecem em obra_equipamento;
     * o NOT IN deixa só os que não estão nessa lista.
     *
     * @return array linhas com as chaves 'tipo' (valor do banco, ex.: 'inversor'),
     *               'modelo', 'fabricante' e 'precoAtual'
     */
    public static function equipamentosNuncaUsados(): array
    {
        $bd = Conexao::obter();
        $sql = "SELECT equipamento.tipo,
                       equipamento.modelo,
                       fabricante.nome AS fabricante,
                       equipamento.precoAtual
                FROM equipamento
                INNER JOIN fabricante ON equipamento.fabricante_id = fabricante.id
                WHERE (equipamento.id NOT IN (SELECT obra_equipamento.equipamento_id FROM obra_equipamento))
                ORDER BY equipamento.tipo, equipamento.modelo";

        $retorno = $bd->query($sql);
        return $retorno->fetch_all(MYSQLI_ASSOC);
    }

    /**
     * Consulta 12 (aninhada) - RF22.
     * Mostra a concessionária que mais demora para homologar: a de maior média de
     * dias entre o protocolo e a aprovação, contando só as obras já aprovadas.
     *
     * Duas subconsultas, uma dentro da outra:
     *   - a de dentro (no FROM, com o apelido "medias") calcula a média de cada concessionária;
     *   - a de fora pega a maior dessas médias (MAX);
     * e o HAVING deixa só a concessionária cuja média é igual a essa maior.
     * Se duas empatarem na maior média, as duas aparecem.
     *
     * @return array linhas (normalmente uma) com as chaves 'nome', 'sigla' e
     *               'diasAprovacao' (média de dias, com casas decimais)
     */
    public static function concessionariaMaisDemorada(): array
    {
        $bd = Conexao::obter();
        $sql = "SELECT concessionaria.nome,
                       concessionaria.sigla,
                       AVG(DATEDIFF(obra.dataAprovacao, obra.dataProtocolo)) AS diasAprovacao
                FROM concessionaria
                INNER JOIN obra ON obra.concessionaria_id = concessionaria.id
                WHERE (obra.dataAprovacao IS NOT NULL)
                GROUP BY concessionaria.nome, concessionaria.sigla
                HAVING AVG(DATEDIFF(obra.dataAprovacao, obra.dataProtocolo)) = (
                    SELECT MAX(medias.diasAprovacao)
                    FROM (
                        SELECT AVG(DATEDIFF(obra.dataAprovacao, obra.dataProtocolo)) AS diasAprovacao
                        FROM concessionaria
                        INNER JOIN obra ON obra.concessionaria_id = concessionaria.id
                        WHERE (obra.dataAprovacao IS NOT NULL)
                        GROUP BY concessionaria.id
                    ) AS medias
                )
                ORDER BY diasAprovacao DESC";

        $retorno = $bd->query($sql);
        return $retorno->fetch_all(MYSQLI_ASSOC);
    }
}
