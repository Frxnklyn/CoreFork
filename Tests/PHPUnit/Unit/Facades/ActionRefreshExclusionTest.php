<?php
namespace exface\Core\Tests\PHPUnit\Unit\Facades;

use exface\Core\Actions\SendToWidget;
use exface\Core\CommonLogic\Model\App;
use exface\Core\CommonLogic\Workbench;
use exface\Core\Facades\AbstractAjaxFacade\Elements\JqueryButtonTrait;
use exface\Core\Facades\AbstractAjaxFacade\Elements\JqueryContainerTrait;
use exface\Core\Interfaces\Actions\iCallOtherActions;
use exface\Core\Interfaces\Model\MetaObjectInterface;
use exface\Core\Interfaces\Model\UiPageInterface;
use exface\Core\Interfaces\WidgetInterface;
use exface\Core\Widgets\Button;
use exface\Core\Widgets\Container;
use PHPUnit\Framework\TestCase;
use ReflectionProperty;

class ActionRefreshExclusionTest extends TestCase
{
    /**
     * The excluded input and SendToWidget target must use widget IDs, even in a chain.
     */
    public function testDisabledInputRefreshExcludesInputAndChainTarget() : void
    {
        $button = $this->createButton(false);
        $send = $this->getMockBuilder(SendToWidget::class)
            ->disableOriginalConstructor()->onlyMethods(['getTargetWidgetId'])->getMock();
        $send->expects(self::once())->method('getTargetWidgetId')->willReturn('preview_count');
        $chain = $this->createStub(iCallOtherActions::class);
        $chain->method('getActions')->willReturn([$send]);
        $chain->method('getEffects')->willReturn([]);
        $chain->method('getAliasWithNamespace')->willReturn('exface.Core.ActionChain');

        $js = (new ActionRefreshButtonFixture($button))->buildJsTriggerActionEffects($chain, true);

        self::assertStringContainsString('refresh_not_widgets: [ "button", "dialog", "preview_count" ]', $js);
    }

    /**
     * Explicitly enabled input refresh must not be excluded.
     */
    public function testEnabledInputRefreshRemainsExplicitlyRequested() : void
    {
        $button = $this->createButton(true);
        $action = $this->createStub(iCallOtherActions::class);
        $action->method('getActions')->willReturn([]);
        $action->method('getEffects')->willReturn([]);
        $action->method('getAliasWithNamespace')->willReturn('exface.Core.ActionChain');

        $js = (new ActionRefreshButtonFixture($button))->buildJsTriggerActionEffects($action, true);

        self::assertStringContainsString('refresh_widgets: [ "dialog",  ]', $js);
        self::assertStringContainsString('refresh_not_widgets: [  ]', $js);
    }

    /**
     * A UI5 control ID is different from the widget ID used by action events.
     */
    public function testContainerComparesEventExclusionsToWidgetId() : void
    {
        $object = $this->createStub(MetaObjectInterface::class);
        $object->method('getAliasWithNamespace')->willReturn('example.Object');
        $container = $this->getMockBuilder(Container::class)->disableOriginalConstructor()
            ->onlyMethods(['getId', 'getMetaObject', 'getMetaObjectsEffectingThisWidget'])->getMock();
        $container->method('getId')->willReturn('dialog');
        $container->expects(self::once())->method('getMetaObject')->willReturn($object);
        $container->method('getMetaObjectsEffectingThisWidget')->willReturn([]);

        $js = (new ActionRefreshContainerFixture($container))->buildListener();

        self::assertStringContainsString('var sWidgetId = "dialog";', $js);
        self::assertStringContainsString('actionperformed.page__dialog', $js);
        self::assertStringContainsString('oParams.refresh_not_widgets.indexOf(sWidgetId)', $js);
    }

    /**
     * Creates a button with distinct input and trigger widget IDs.
     */
    private function createButton(bool $refreshInput) : Button
    {
        $input = $this->createStub(WidgetInterface::class);
        $input->method('getId')->willReturn('dialog');
        $page = $this->createStub(UiPageInterface::class);
        $page->method('getAliasWithNamespace')->willReturn('example.page');
        $button = $this->getMockBuilder(Button::class)->disableOriginalConstructor()
            ->onlyMethods(['getId', 'getInputWidget', 'getPage'])->getMock();
        $button->method('getId')->willReturn('button');
        $button->expects(self::atLeastOnce())->method('getPage')->willReturn($page);
        $button->method('getInputWidget')->willReturn($input);
        $button->setRefreshInput($refreshInput);
        return $button;
    }
}

class ActionRefreshButtonFixture
{
    use JqueryButtonTrait;

    private $button;

    public function __construct(Button $button)
    {
        $this->button = $button;
    }

    public function getWidget() : Button
    {
        return $this->button;
    }

    protected function buildJsCloseDialog() : string
    {
        return '';
    }
}

class ActionRefreshContainerFixture
{
    use JqueryContainerTrait;

    private $container;
    private $workbench;

    public function __construct(Container $container)
    {
        $this->container = $container;
        $this->workbench = new Workbench();
        $app = $this->workbench->getCoreApp();
        (new ReflectionProperty(App::class, 'translator'))->setValue($app, $app->getTranslator('en_US'));
    }

    public function buildListener() : string
    {
        return $this->buildJsRegisterOnActionPerformed('refresh();');
    }

    public function getWidget() : Container
    {
        return $this->container;
    }

    public function getMetaObject() : MetaObjectInterface
    {
        return $this->container->getMetaObject();
    }

    public function getId() : string
    {
        return 'page__dialog';
    }

    public function getCaption() : string
    {
        return 'Dialog';
    }

    public function escapeString($value) : string
    {
        return json_encode($value);
    }

    public function escapeBool($value) : string
    {
        return $value ? 'true' : 'false';
    }

    public function buildJsChangesGetter($visibleOnly) : string
    {
        return '[]';
    }

    public function buildJsShowMessageSuccess($message) : string
    {
        return 'notify(' . $message . ');';
    }

    public function getWorkbench() : Workbench
    {
        return $this->workbench;
    }
}
