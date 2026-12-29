<?php

namespace Cube\Website;

/* Beitrag suchen und entscheiden, mit welchem Template er ausgegeben wird */

final class PageFinder
{
    public function __construct(
        private readonly PageRepository $pages
    ) {}

    public function find(
        PageRequest $request,
        bool $preview
    ): Page
    {
        if( $request->postId === null && $request->url === null && $request->template === null ) {
            throw PageError::notFound('ID, URL or template missing');
        }

        $post = null;
        if( $request->postId !== null || $request->url !== null ) {
            $post = $this->pages->post($request->postId, $request->url, $preview) ?? throw PageError::notFound("Post doesn't exist");
        }

        $template = null;
        if( $request->template !== null ) {
            $template = $this->pages->template($request->template) ?? throw PageError::notFound("Template doesn't exist");
        }

        // Nur mit Template wird bewusst nicht gecacht: Solche Templates können Angaben aus der Adresse auswerten, die der
        // Cache nicht unterscheidet
        if( $post === null ) {
            return new Page(null, $template, 0);
        }

        if( $template === null ) {
            $template = $this->own($post, 'assigned') ?? $this->own($post, 'default') ?? throw PageError::notFound('Template missing');
            [$cachetime, $caching] = [$template['cachetime'], $template['caching']];
            unset($template['cachetime'], $template['caching']);
        }
        elseif( $this->isAllowed($post, $template) ) {
            [$cachetime, $caching] = [$template['cachetime'], $template['caching']];
        }
        else {
            throw PageError::notFound('Template forbidden');
        }

        return new Page($post, $template, !$preview && $caching === 'enabled' ? max(0, (int)$cachetime) : 0);
    }

    // Template des Beitrags (assigned) oder seines Containers (default)
    private function own(
        array $post,
        string $kind
    ): ?array
    {
        return $post["{$kind}Path"] === null ? null : [
            'id'        => $post["{$kind}TemplateId"],
            'path'      => $post["{$kind}Path"],
            'cachetime' => $post["{$kind}Cachetime"],
            'caching'   => $post["{$kind}Caching"]
        ];
    }

    // Ein Template aus der Adresse muss zum Beitrag gehören oder für seinen Container freigegeben sein
    private function isAllowed(
        array $post,
        array $template
    ): bool
    {
        if( in_array($template['id'], [$post['assignedTemplateId'], $post['defaultTemplateId']]) ) {
            return true;
        }

        // Ungültiges JSON = keine Freigabe
        $available = json_decode((string)$template['available'], true);

        return is_array($available) && in_array((int)$post['containerId'], array_map('intval', $available), true);
    }
}
