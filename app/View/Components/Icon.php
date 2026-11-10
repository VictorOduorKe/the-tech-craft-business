<?php

namespace App\View\Components;

use App\Services\IconCatalogue;
use App\Services\ManagedIconService;
use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

class Icon extends Component
{
    public string $path = '';
    public bool $isCustomSvg = false;
    public ?string $customSvgUrl = null;
    public ?string $alt = null;

    /**
     * Create a new component instance.
     */
    public function __construct(
        public string $name = 'business',
        public string $class = 'icon',
        public ?string $ariaLabel = null
    ) {
        try {
            $managedService = app(ManagedIconService::class);
            $icon = $managedService->find($name);

            if ($icon && $icon->isCustomSvg() && !empty($icon->storage_url)) {
                $this->isCustomSvg = true;
                $this->customSvgUrl = $icon->storage_url;
                $this->alt = $icon->name;
                return;
            }

            $resolvedPath = $icon?->renderable_inner_svg ?? $managedService->getSvgPath($name);
        } catch (\Throwable $e) {
            $resolvedPath = null;
        }

        $this->path = $resolvedPath
            ?? IconCatalogue::getSvgPath($name)
            ?? IconCatalogue::getSvgPath('business');
    }

    /**
     * Get the view / contents that represent the component.
     */
    public function render(): View|Closure|string
    {
        return view('components.icon');
    }
}
