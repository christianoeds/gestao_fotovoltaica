<?php

/**
 * Modelo da tabela "obra": todo o SQL das obras fica aqui.
 *
 * Colunas: id, cliente_id, engenheiro_id, concessionaria_id, cidade_id,
 *          numeroUc, logradouro, numero, bairro, tipoLigacao,
 *          dataContrato, valorContrato, dataProtocolo, dataAprovacao,
 *          dataPrevista, dataConclusao
 *
 * As colunas se dividem em dois grupos, gravados por funções diferentes:
 *   - dados do contrato (UC02, "Manter obras"): inserir() e atualizar();
 *   - andamento (UC08, "Registrar andamento"): registrarAndamento(),
 *     com as datas de protocolo, aprovação e conclusão.
 * Os equipamentos da obra ficam em outra tabela (obra_equipamento, UC09).
 *
 * Regras garantidas pelo banco:
 *   - cliente_id, engenheiro_id, concessionaria_id e cidade_id precisam existir (4 chaves estrangeiras);
 *   - tipoLigacao só aceita os valores de TIPOS_LIGACAO (RN04);
 *   - valorContrato > 0 (RN05);
 *   - protocolo, prevista e conclusão não podem ser anteriores ao contrato, e a aprovação
 *     só existe junto com o protocolo e não pode ser anterior a ele (RN06);
 *   - excluir a obra exclui os equipamentos dela (ON DELETE CASCADE, RN03).
 *
 * Valores calculados (não são colunas, RN08, RN09 e RN11): veja o SELECT abaixo.
 *
 * Nas funções que gravam o contrato, os dados vão num array com as chaves
 * 'cliente_id', 'engenheiro_id', 'concessionaria_id', 'cidade_id', 'numeroUc',
 * 'logradouro', 'numero', 'bairro', 'tipoLigacao', 'dataContrato',
 * 'valorContrato' e 'dataPrevista' (são 12 valores: em array, cada um tem nome).
 * Datas no formato do banco ('2026-06-01'); valor com ponto decimal ('34500.00').
 *
 * Uso:
 *   $obras = Obra::listar();
 *   $obra  = Obra::buscar(3);
 *   $id    = Obra::inserir($dados);
 *   Obra::atualizar(3, $dados);
 *   Obra::registrarAndamento(3, '2026-06-10', null, null);
 *   Obra::excluir(3);
 */
class Obra
{
    /**
     * Tipos aceitos pelo CHECK ck_obra_tipo_ligacao: valor gravado => texto para a tela (RN04).
     */
    public const TIPOS_LIGACAO = [
        'monofasica' => 'Monofásica',
        'bifasica'   => 'Bifásica',
        'trifasica'  => 'Trifásica',
    ];

    /**
     * O SELECT usado no buscar(): a obra completa, com os nomes de quem está
     * ligado a ela e os valores calculados (para os detalhes, o andamento e os
     * equipamentos da obra). A lista de obras usa uma consulta mais curta (listar()).
     *
     * JOINs (as 4 chaves estrangeiras da obra):
     *   obra → cliente → pessoa     (nome do cliente)
     *   obra → engenheiro → pessoa  (nome do engenheiro)
     *   obra → concessionaria
     *   obra → cidade               (cidade do local da instalação)
     *
     * A tabela pessoa entra DUAS vezes, uma para o cliente e outra para o engenheiro.
     * Por isso cada uma ganha um apelido (AS pessoaCliente, AS pessoaEngenheiro):
     * sem eles, "pessoa.nome" seria ambíguo (de qual das duas?).
     *
     * Valores calculados:
     *   potenciaKwp     soma de quantidade × potência dos MÓDULOS da obra, ÷ 1000 (RN08).
     *                   É uma subconsulta: para cada obra, soma os itens dela em
     *                   obra_equipamento. COALESCE troca o NULL (obra sem módulos) por 0;
     *   diasHomologacao dias entre o protocolo e a aprovação (RN09); NULL se não foi aprovada;
     *   atrasada        1 se não foi concluída e a data prevista já passou (RN11), senão 0;
     *   diasAtraso      há quantos dias passou da data prevista (só nas atrasadas; senão NULL).
     */
    private const SELECT = 'SELECT obra.id,
                                   obra.cliente_id,
                                   obra.engenheiro_id,
                                   obra.concessionaria_id,
                                   obra.cidade_id,
                                   obra.numeroUc,
                                   obra.logradouro,
                                   obra.numero,
                                   obra.bairro,
                                   obra.tipoLigacao,
                                   obra.dataContrato,
                                   obra.valorContrato,
                                   obra.dataProtocolo,
                                   obra.dataAprovacao,
                                   obra.dataPrevista,
                                   obra.dataConclusao,
                                   pessoaCliente.nome    AS cliente,
                                   pessoaEngenheiro.nome AS engenheiro,
                                   engenheiro.crea,
                                   concessionaria.sigla  AS concessionaria,
                                   cidade.nome           AS cidade,
                                   cidade.uf,
                                   (
                                       SELECT ROUND(COALESCE(SUM(obra_equipamento.quantidade * equipamento.potenciaW), 0) / 1000, 2)
                                       FROM obra_equipamento
                                       INNER JOIN equipamento ON equipamento.id = obra_equipamento.equipamento_id
                                       WHERE obra_equipamento.obra_id = obra.id
                                         AND equipamento.tipo = \'modulo\'
                                   ) AS potenciaKwp,
                                   DATEDIFF(obra.dataAprovacao, obra.dataProtocolo) AS diasHomologacao,
                                   (obra.dataConclusao IS NULL AND obra.dataPrevista < CURDATE()) AS atrasada,
                                   IF(
                                       obra.dataConclusao IS NULL AND obra.dataPrevista < CURDATE(),
                                       DATEDIFF(CURDATE(), obra.dataPrevista),
                                       NULL
                                   ) AS diasAtraso
                            FROM obra
                            INNER JOIN cliente                    ON cliente.id = obra.cliente_id
                            INNER JOIN pessoa AS pessoaCliente    ON pessoaCliente.id = cliente.pessoa_id
                            INNER JOIN engenheiro                 ON engenheiro.id = obra.engenheiro_id
                            INNER JOIN pessoa AS pessoaEngenheiro ON pessoaEngenheiro.id = engenheiro.pessoa_id
                            INNER JOIN concessionaria             ON concessionaria.id = obra.concessionaria_id
                            INNER JOIN cidade                     ON cidade.id = obra.cidade_id';

    /**
     * Devolve as obras, da contratada mais recentemente para a mais antiga,
     * só com o que a lista de obras mostra (o resumo de cada uma).
     *
     * É uma consulta mais curta que a do buscar(): só 4 JOINs, um para cada nome
     * que a lista mostra, e nenhum valor calculado. A situação da obra (concluída,
     * atrasada ou em andamento) a visão calcula pelas datas.
     *   obra → cliente → pessoa  (nome do cliente: o cliente não tem nome, a pessoa tem)
     *   obra → cidade            (cidade e UF do local da instalação)
     *   obra → concessionaria    (sigla)
     *
     * Com $busca, traz só as obras cujo cliente, cidade ou número da unidade
     * consumidora (UC) contém o texto: "marcos" encontra as obras do cliente
     * Marcos, "formiga" as instaladas em Formiga.
     *
     * @param string $busca parte do nome do cliente, da cidade ou do número da UC; vazio traz todas
     * @return array lista de obras; cada uma com 'id', 'numeroUc', 'dataContrato',
     *               'valorContrato', 'dataPrevista', 'dataConclusao', 'cliente',
     *               'cidade', 'uf' e 'concessionaria' (a sigla)
     */
    public static function listar(string $busca = ''): array
    {
        $bd = Conexao::obter();

        $sql = 'SELECT obra.id,
                       obra.numeroUc,
                       obra.dataContrato,
                       obra.valorContrato,
                       obra.dataPrevista,
                       obra.dataConclusao,
                       pessoa.nome          AS cliente,
                       cidade.nome          AS cidade,
                       cidade.uf,
                       concessionaria.sigla AS concessionaria
                FROM obra
                INNER JOIN cliente        ON cliente.id = obra.cliente_id
                INNER JOIN pessoa         ON pessoa.id = cliente.pessoa_id
                INNER JOIN cidade         ON cidade.id = obra.cidade_id
                INNER JOIN concessionaria ON concessionaria.id = obra.concessionaria_id
                WHERE pessoa.nome     LIKE ?
                   OR cidade.nome     LIKE ?
                   OR obra.numeroUc   LIKE ?
                ORDER BY obra.dataContrato DESC, obra.id DESC';

        // No LIKE, % quer dizer "qualquer texto" e _ quer dizer "qualquer letra".
        // addcslashes põe uma \ antes desses símbolos para serem procurados como texto comum.
        // Busca vazia vira '%', que traz todas as obras.
        $padrao = '%' . addcslashes($busca, '%_\\') . '%';

        $comando = $bd->prepare($sql);

        // O mesmo padrão nos três "?".
        $comando->bind_param('sss', $padrao, $padrao, $padrao);
        $comando->execute();

        return $comando->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    /**
     * Busca uma obra pelo id.
     *
     * @param int $id id da obra
     * @return array|null a obra, ou null se não existir obra com esse id; com as colunas
     *                    da tabela e as chaves 'cliente', 'engenheiro', 'crea',
     *                    'concessionaria' (a sigla), 'cidade', 'uf', 'potenciaKwp',
     *                    'diasHomologacao', 'atrasada' (1 ou 0) e 'diasAtraso'
     */
    public static function buscar(int $id): ?array
    {
        $bd = Conexao::obter();

        $sql = self::SELECT . '
                WHERE obra.id = ?';

        $comando = $bd->prepare($sql);
        $comando->bind_param('i', $id);
        $comando->execute();

        // fetch_assoc: lê UMA linha. Sem linha (id não existe), vem null.
        $obra = $comando->get_result()->fetch_assoc();

        return $obra ?: null;
    }

    /**
     * Cadastra uma obra nova (os dados do contrato; o andamento começa vazio).
     *
     * Erros que o banco pode devolver (mysqli_sql_exception):
     *   1452: cliente, engenheiro, concessionária ou cidade não existe
     *         (a mensagem diz qual chave recusou: fk_obra_cliente, fk_obra_engenheiro...);
     *   4025: algum CHECK recusou (tipo de ligação, valor ou data prevista antes do contrato).
     *
     * @param array $dados os 12 dados do contrato (chaves descritas no topo da classe)
     * @return int id gerado para a obra nova
     */
    public static function inserir(array $dados): int
    {
        $bd = Conexao::obter();

        $sql = 'INSERT INTO obra
                    (cliente_id, engenheiro_id, concessionaria_id, cidade_id,
                     numeroUc, logradouro, numero, bairro, tipoLigacao,
                     dataContrato, valorContrato, dataPrevista)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)';

        $comando = $bd->prepare($sql);

        // "iiiissssssss": os 4 ids (inteiros) e 8 textos.
        // As datas vão como texto no formato do banco ('2026-06-01'), e o valor
        // como texto com ponto ('34500.00'): dinheiro não pode ser float (é aproximado).
        $comando->bind_param(
            'iiiissssssss',
            $dados['cliente_id'],
            $dados['engenheiro_id'],
            $dados['concessionaria_id'],
            $dados['cidade_id'],
            $dados['numeroUc'],
            $dados['logradouro'],
            $dados['numero'],
            $dados['bairro'],
            $dados['tipoLigacao'],
            $dados['dataContrato'],
            $dados['valorContrato'],
            $dados['dataPrevista']
        );
        $comando->execute();

        // id que o AUTO_INCREMENT gerou para esta obra.
        return $comando->insert_id;
    }

    /**
     * Altera os dados do contrato de uma obra (não mexe no andamento).
     *
     * Pode devolver os mesmos erros do inserir() (1452 e 4025). Atenção: mudar a
     * data do contrato para DEPOIS de uma data do andamento já gravada (ex.: do
     * protocolo) também é recusado pelos CHECKs, com o 4025 (RN06).
     *
     * @param int   $id    id da obra que será alterada
     * @param array $dados os 12 dados do contrato (chaves descritas no topo da classe)
     */
    public static function atualizar(int $id, array $dados): void
    {
        $bd = Conexao::obter();

        // O WHERE é essencial: sem ele, o UPDATE mudaria TODAS as obras.
        $sql = 'UPDATE obra
                SET cliente_id        = ?,
                    engenheiro_id     = ?,
                    concessionaria_id = ?,
                    cidade_id         = ?,
                    numeroUc          = ?,
                    logradouro        = ?,
                    numero            = ?,
                    bairro            = ?,
                    tipoLigacao       = ?,
                    dataContrato      = ?,
                    valorContrato     = ?,
                    dataPrevista      = ?
                WHERE id = ?';

        $comando = $bd->prepare($sql);

        // "iiiissssssssi": os mesmos tipos do inserir() e, no fim, o id (inteiro) do WHERE.
        $comando->bind_param(
            'iiiissssssssi',
            $dados['cliente_id'],
            $dados['engenheiro_id'],
            $dados['concessionaria_id'],
            $dados['cidade_id'],
            $dados['numeroUc'],
            $dados['logradouro'],
            $dados['numero'],
            $dados['bairro'],
            $dados['tipoLigacao'],
            $dados['dataContrato'],
            $dados['valorContrato'],
            $dados['dataPrevista'],
            $id
        );
        $comando->execute();
    }

    /**
     * Grava o andamento da obra (UC08): as datas de protocolo, de aprovação e
     * de conclusão. Data null = ainda não aconteceu (o banco grava NULL).
     *
     * Os CHECKs do banco recusam com o 4025 (RN06):
     *   - protocolo ou conclusão anteriores à data do contrato;
     *   - aprovação sem protocolo, ou anterior ao protocolo.
     *
     * @param int         $id            id da obra
     * @param string|null $dataProtocolo data do pedido de homologação ('2026-06-10'), ou null
     * @param string|null $dataAprovacao data da aprovação da concessionária, ou null
     * @param string|null $dataConclusao data da conclusão da instalação, ou null
     */
    public static function registrarAndamento(
        int $id,
        ?string $dataProtocolo,
        ?string $dataAprovacao,
        ?string $dataConclusao
    ): void {
        $bd = Conexao::obter();

        $sql = 'UPDATE obra
                SET dataProtocolo = ?,
                    dataAprovacao = ?,
                    dataConclusao = ?
                WHERE id = ?';

        $comando = $bd->prepare($sql);

        // "sssi": as 3 datas (texto ou null) e o id.
        $comando->bind_param('sssi', $dataProtocolo, $dataAprovacao, $dataConclusao, $id);
        $comando->execute();
    }

    /**
     * Exclui uma obra e, junto, os equipamentos registrados nela (RN03).
     *
     * Quem apaga os equipamentos é o próprio banco: a chave estrangeira
     * fk_obra_equipamento_obra tem ON DELETE CASCADE. Como tudo acontece dentro
     * de um comando só, não precisa de transação: ou apaga tudo, ou nada.
     *
     * Nenhuma outra tabela aponta para obra, então aqui não há o erro 1451.
     *
     * @param int $id id da obra que será excluída
     */
    public static function excluir(int $id): void
    {
        $bd = Conexao::obter();

        // O WHERE é essencial: sem ele, o DELETE apagaria TODAS as obras.
        $comando = $bd->prepare('DELETE FROM obra WHERE id = ?');
        $comando->bind_param('i', $id);
        $comando->execute();
    }
}
