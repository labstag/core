<?php

namespace Labstag\Block;

use Exception;
use Labstag\Block\Traits\CacheableTrait;
use Labstag\Entity\Block;
use Labstag\Entity\BreadcrumbBlock as EntityBreadcrumbBlock;
use Labstag\Entity\Page;
use Labstag\Enum\PageEnum;
use Override;
use Spatie\SchemaOrg\Schema;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Translation\TranslatableMessage;

class BreadcrumbBlock extends BlockAbstract
{
    use CacheableTrait;

    #[Override]
    public function content(string $view, Block $block): ?Response
    {
        if (!$this->isShow($block)) {
            return null;
        }

        $data = $this->getData($block);

        return $this->render($view, $data);
    }

    /**
     * @param mixed[] $data
     */
    #[Override]
    public function generate(Block $block, array $data, bool $disable): void
    {
        unset($disable);
        $entity = $data['entity'];
        if ($entity instanceof Page && PageEnum::HOME->value == $entity->getType()) {
            $this->setShow($block, false);

            return;
        }

        $request = $this->requestStack->getCurrentRequest();
        $slug    = $request->attributes->get('slug');
        $urls    = $this->setBreadcrumb($slug);
        $params  = $this->getParamsAttributes($request);
        if ([] === $urls) {
            $this->setShow($block, false);

            return;
        }

        $jsonLd = $this->getJsonLd($urls);
        $this->setData(
            $block,
            [
                'jsonLd' => $jsonLd,
                'params' => $params,
                'urls'   => $urls,
                'block'  => $block,
                'data'   => $data,
            ]
        );
    }

    public function getClass(): string
    {
        return EntityBreadcrumbBlock::class;
    }

    /**
     * @param array<int, array<string, mixed>> $urls
     */
    public function getJsonLd($urls): string|false
    {
        try {
            $breadcrumbList = Schema::breadcrumbList();
            $breadcrumbs    = [];
            foreach ($urls as $position => $data) {
                $item = Schema::listItem();
                $item->position($position + 1);
                $item->name($data['title']);
                $item->item(
                    Schema::webPage()->url(
                        $this->router->generate(
                            'front',
                            [
                                'slug' => $data['url'],
                            ],
                            0
                        )
                    )
                );
                $breadcrumbs[] = $item;
            }

            $breadcrumbList->itemListElement($breadcrumbs);

            $jsonLd = $breadcrumbList->jsonSerialize();
        } catch (Exception $exception) {
            return $exception->getMessage();
        }

        return json_encode($jsonLd);
    }

    #[Override]
    public function getName(): TranslatableMessage
    {
        return new TranslatableMessage('Breadcrumb');
    }

    #[Override]
    public function getType(): string
    {
        return 'breadcrumb';
    }

    /**
     * @return array<string, mixed>
     */
    private function getParamsAttributes(Request $request): array
    {
        $params = $request->attributes->get('_route_params', []);
        if (isset($params['slug'])) {
            unset($params['slug']);
        }

        if (isset($params['page']) && 1 == $params['page']) {
            unset($params['page']);
        }

        $query = $request->query->all();
        foreach ($query as $key => $value) {
            if (!in_array($key, ['title', 'categories', 'sagas', 'year', 'order', 'orderby'], true)) {
                continue;
            }

            $params[$key] = $value;
        }

        return $params;
    }

    /**
     * @return mixed[]
     */
    private function setBreadcrumb(?string $slug): array
    {
        $currentSlug = $slug;
        $urls        = [];
        while ('' != $currentSlug) {
            foreach ($this->datas as $data) {
                if ($data->match($currentSlug)) {
                    $entity = $data->getEntity($currentSlug);
                    $urls[] = [
                        'title' => $data->getTitle($entity),
                        'url'   => $currentSlug,
                    ];
                    break;
                }
            }

            $currentSlug = (0 < substr_count($currentSlug, '/')) ? substr(
                $currentSlug,
                0,
                strrpos($currentSlug, '/')
            ) : '';
        }

        $urls[] = [
            'title' => $this->translator->trans('Home'),
            'url'   => '',
        ];

        return array_reverse($urls);
    }
}
