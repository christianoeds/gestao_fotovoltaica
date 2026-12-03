<?php
/**
 * Visão do resultado de um relatório (UC11, passos 3 e 4, A1, E1 e E2).
 *
 * Serve para os 12 relatórios: o que muda de um para o outro vem da descrição
 * do relatório na constante RELATORIOS do RelatorioControlador.
 *
 * Variáveis recebidas do RelatorioControlador::ver():
 *   $chave      a chave do relatório na URL (ex.: 'garantias-a-vencer')
 *   $relatorio  a descrição do relatório: 'rf', 'tipo', 'titulo', 'descricao',
 *               'parametro' (null ou rotulo/sufixo/padrao/maximo) e 'colunas'
 *   $linhas     null = a consulta não foi executada (relatório com parâmetro
 *               esperando o Gerar, ou valor recusado);
 *               []   = executada, sem resultado (E1);
 *               lista de linhas = o resultado
 *   $valor      o valor do parâmetro, como o usuário digitou (para refazer o campo)
 *   $erro       a mensagem do problema no valor (E2), ou null
 *
 * Esta visão roda no mesmo escopo do layout: nenhuma variável daqui usa os nomes
 * que ele usa ($titulo, $conteudo, $mensagem, $pagina, $icone...).
 *
 * Componentes do daisyUI usados: badge, btn, card, fieldset, input e table.
 */

/** @var string     $chave */
/** @var array      $relatorio */
/** @var array|null $linhas */
/** @var string     $valor */
/** @var string|null $erro */

$parametro = $relatorio['parametro'];
$colunas   = $relatorio['colunas'];

// Formatos numéricos: ficam alinhados à direita, para as casas se alinharem.
$formatosNumericos = ['inteiro', 'dinheiro', 'dias', 'kwp'];

$nomesMeses = [
    1 => 'Janeiro', 'Fevereiro', 'Março', 'Abril', 'Maio', 'Junho',
    'Julho', 'Agosto', 'Setembro', 'Outubro', 'Novembro', 'Dezembro',
];

/**
 * Transforma o valor que veio do banco no texto da célula, conforme o formato
 * da coluna (os formatos estão explicados na constante RELATORIOS).
 * Devolve HTML já protegido com htmlspecialchars.
 *
 * É uma função anônima (guardada numa variável) para não criar uma função
 * global com nome, que daria erro se a visão fosse incluída duas vezes.
 * "use ($nomesMeses)" deixa ela enxergar essa variável de fora.
 */
$formatarCelula = function (mixed $dado, string $formato) use ($nomesMeses): string {
    // Valor vazio no banco (NULL): um traço, em cinza.
    if ($dado === null || $dado === '') {
        return '<span class="text-base-content/40">—</span>';
    }

    switch ($formato) {
        case 'obra':
            // O número da obra vira link para os detalhes dela.
            $id = (int) $dado;
            return '<a href="index.php?pagina=obras&acao=detalhes&id=' . $id . '" class="link link-hover font-medium">#' . $id . '</a>';

        case 'inteiro':
            return number_format((int) $dado, 0, ',', '.');

        case 'dinheiro':
            return 'R$&nbsp;' . Formato::valor($dado);

        case 'data':
            return htmlspecialchars(Formato::data($dado));

        case 'dias':
            // Média (RF22) vem com casas decimais ("68.3333"): mostra uma casa.
            $dias  = (float) $dado;
            $casas = floor($dias) == $dias ? 0 : 1;
            return number_format($dias, $casas, ',', '.') . ($dias == 1 ? ' dia' : ' dias');

        case 'kwp':
            return number_format((float) $dado, 2, ',', '.') . ' kWp';

        case 'documento':
            return htmlspecialchars(Formato::cpfCnpj($dado));

        case 'tipoEquipamento':
            // 'modulo' → 'Módulo'; se aparecer um tipo desconhecido, mostra como veio.
            return htmlspecialchars(Equipamento::TIPOS[$dado] ?? $dado);

        case 'mes':
            return $nomesMeses[(int) $dado] ?? htmlspecialchars((string) $dado);

        default: // 'texto'
            return htmlspecialchars((string) $dado);
    }
};
?>
<!-- Cabeçalho: o RF, o tipo de consulta, a frase do relatório e o Voltar -->
<div class="mb-6 flex flex-wrap items-start justify-between gap-4">
    <div>
        <div class="mb-1 flex items-center gap-2">
            <span class="badge badge-ghost badge-sm"><?= htmlspecialchars($relatorio['rf']) ?></span>
            <span class="badge badge-outline badge-sm"><?= htmlspecialchars($relatorio['tipo']) ?></span>
        </div>
        <p class="text-sm text-base-content/70"><?= htmlspecialchars($relatorio['descricao']) ?></p>
    </div>

    <a
        href="index.php?pagina=relatorios"
        class="btn border-base-300 bg-base-100 hover:bg-base-200"
    >
        <i data-lucide="arrow-left" class="size-4"></i>
        Relatórios
    </a>
</div>

<?php if ($parametro !== null): ?>
    <!-- UC11, A1: o campo do parâmetro.
         Formulário GET, como a busca das listas: o valor vai na URL (&valor=6).
         Os campos escondidos repetem a página, a ação e o relatório, porque o
         GET troca toda a URL pelos campos do formulário. -->
    <form method="get" action="index.php" class="card mb-6 border border-base-300 bg-base-100 shadow-sm">
        <input type="hidden" name="pagina" value="relatorios">
        <input type="hidden" name="acao" value="ver">
        <input type="hidden" name="relatorio" value="<?= htmlspecialchars($chave) ?>">

        <div class="card-body flex-row flex-wrap items-end gap-3">
            <fieldset class="fieldset py-0">
                <label for="valor" class="fieldset-legend pt-0">
                    <?= htmlspecialchars($parametro['rotulo']) ?>
                </label>

                <!-- join do daisyUI: o campo e a unidade ("obras", "meses") grudados -->
                <div class="join">
                    <!-- type="number" com min e max: o navegador já recusa valores fora da faixa.
                         Mesmo assim, o controlador confere de novo (E2): a URL pode ser digitada à mão. -->
                    <input
                        type="number"
                        id="valor"
                        name="valor"
                        required
                        min="1"
                        max="<?= (int) $parametro['maximo'] ?>"
                        step="1"
                        value="<?= htmlspecialchars($valor) ?>"
                        class="input join-item w-28 tabular-nums <?= $erro !== null ? 'input-error' : '' ?>"
                        <?= $erro !== null ? 'aria-invalid="true" aria-describedby="erro-valor"' : '' ?>
                    >
                    <span class="join-item flex items-center border border-base-300 bg-base-200 px-3 text-sm">
                        <?= htmlspecialchars($parametro['sufixo']) ?>
                    </span>
                </div>
            </fieldset>

            <button type="submit" class="btn btn-primary">
                <i data-lucide="play" class="size-4"></i>
                Gerar
            </button>

            <?php if ($erro !== null): ?>
                <!-- UC11, E2: o valor foi recusado e a consulta não foi executada -->
                <p id="erro-valor" class="flex w-full items-center gap-1 text-sm text-error">
                    <i data-lucide="circle-alert" class="size-4"></i>
                    <?= htmlspecialchars($erro) ?>
                </p>
            <?php endif; ?>
        </div>
    </form>
<?php endif; ?>

<?php if ($linhas === null): ?>

    <?php if ($erro === null): ?>
        <!-- Relatório com parâmetro, aberto pela primeira vez: ainda não executou -->
        <div class="rounded-box border border-dashed border-base-300 bg-base-100 p-8 text-center text-base-content/60">
            Informe o valor e clique em <strong>Gerar</strong> para ver o resultado.
        </div>
    <?php endif; ?>

<?php elseif (empty($linhas)): ?>

    <!-- UC11, E1: a consulta foi executada, mas não trouxe nenhuma linha -->
    <div class="rounded-box border border-dashed border-base-300 bg-base-100 p-8 text-center text-base-content/60">
        Nenhum registro encontrado.
    </div>

<?php else: ?>

    <p class="mb-2 text-sm text-base-content/70">
        <?= count($linhas) ?> registro(s) encontrado(s)
    </p>

    <!-- overflow-x-auto: no celular, se não couber, a tabela rola para o lado.
         whitespace-nowrap: nenhuma célula quebra linha; sem ele, a tabela espremeria
         as colunas (um nome em três linhas) em vez de rolar. -->
    <div class="overflow-x-auto">
        <div class="card w-full bg-base-100 card-xs shadow-sm">
            <div class="card-body">
                <table class="table whitespace-nowrap">
                    <thead>
                        <tr>
                            <?php foreach ($colunas as [$tituloColuna, $formato]): ?>
                                <th class="<?= in_array($formato, $formatosNumericos, true) ? 'text-right' : '' ?>">
                                    <?= htmlspecialchars($tituloColuna) ?>
                                </th>
                            <?php endforeach; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($linhas as $linha): ?>
                            <tr class="hover:bg-base-200/50">
                                <?php foreach ($colunas as $chaveColuna => [$tituloColuna, $formato]): ?>
                                    <!-- Números à direita; tabular-nums: algarismos da mesma largura -->
                                    <td class="<?= in_array($formato, $formatosNumericos, true) ? 'text-right tabular-nums' : '' ?>">
                                        <?= $formatarCelula($linha[$chaveColuna] ?? null, $formato) ?>
                                    </td>
                                <?php endforeach; ?>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

<?php endif; ?>
