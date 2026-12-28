<?php namespace CIC\Cicbase\Scheduler;
use TYPO3\CMS\Core\TypoScript\TypoScriptService;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\CMS\Extbase\Configuration\ConfigurationManager;
use TYPO3\CMS\Extbase\Configuration\ConfigurationManagerInterface;
use TYPO3\CMS\Extbase\Object\ObjectManager;
use TYPO3\CMS\Extbase\Persistence\Generic\PersistenceManager;
use TYPO3\CMS\Scheduler\Execution;

/**
 * Base class for scheduler tasks that use Extbase services.
 *
 * The scheduler stores tasks with serialize(). Only the task's own settings are
 * stored (see __sleep()); the services are built again when the scheduler loads
 * the task (setScheduler()). Storing the services, as this class did while it
 * extended Extbase's command controller task, puts classes with __wakeup() and
 * __destruct() into the stored payload, which the scheduler refuses to
 * deserialize (TYPO3-CORE-SA-2026-018). For the same reason this class must
 * not define __wakeup() itself.
 *
 * @package cicbase
 * @subpackage Scheduler
 */
abstract class AbstractTask extends \TYPO3\CMS\Scheduler\Task\AbstractTask {

	/**
	 * @var \TYPO3\CMS\Extbase\Object\ObjectManager
	 * @inject
	 */
	protected $objectManager;

	/**
	 * @var array
	 */
	protected $settings;

	/**
	 * @var \TYPO3\CMS\Extbase\Persistence\Generic\PersistenceManager
	 * @inject
	 */
	protected $persistenceManager;

	/**
	 *
	 * @var \TYPO3\CMS\Extbase\Configuration\ConfigurationManagerInterface
	 * @inject
	 */
	protected $configurationManager;

	/**
	 * @var \TYPO3\CMS\Extbase\Service\TypoScriptService
	 * @inject
	 */
	protected $typoscriptService;

	/**
	 * AbstractTask constructor.
	 */
	public function __construct() {
		parent::__construct();
		$this->initializeServices();
	}

	/**
	 * Called by the scheduler after it deserializes the task, before execute().
	 */
	public function setScheduler() {
		parent::setScheduler();
		$this->initializeServices();
	}

	/**
	 * Store only the task's own settings: scalars, arrays and the scheduler's
	 * Execution. Every other object is a service, built again by
	 * initializeServices().
	 *
	 * @return string[]
	 */
	public function __sleep() {
		$stored = array_filter(get_object_vars($this), function ($value) {
			return !is_object($value) || $value instanceof Execution;
		});
		return array_keys($stored);
	}

	/**
	 * Builds the services the task uses. Subclasses that need more services
	 * extend this and call the parent first.
	 */
	protected function initializeServices() {
		$this->objectManager = GeneralUtility::makeInstance(ObjectManager::class);
		$this->configurationManager = $this->objectManager->get(ConfigurationManager::class);
		$this->persistenceManager = $this->objectManager->get(PersistenceManager::class);
		$this->typoscriptService = $this->objectManager->get(TypoScriptService::class);
	}

	/**
	 * inject the persistenceManager
	 *
	 * @param \TYPO3\CMS\Extbase\Persistence\Generic\PersistenceManager $persistenceManager
	 * @return void
	 */
	public function injectPersistenceManager(\TYPO3\CMS\Extbase\Persistence\Generic\PersistenceManager $persistenceManager) {
		$this->persistenceManager = $persistenceManager;
	}

	/**
	 * inject the configurationManager
	 *
	 * @param \TYPO3\CMS\Extbase\Configuration\ConfigurationManagerInterface $configurationManager
	 */
	public function injectConfigurationManager(ConfigurationManagerInterface $configurationManager) {
		$this->configurationManager = $configurationManager;
	}


	/**
	 * inject the typoscriptService
	 *
	 * @param \TYPO3\CMS\Extbase\Service\TypoScriptService typoscriptService
	 * @return void
	 */
	public function injectTyposcriptService(\TYPO3\CMS\Extbase\Service\TypoScriptService $typoscriptService) {
		$this->typoscriptService = $typoscriptService;
	}


	/**
	 * A function for injecting dependencies. Should be called first
	 * thing within the overridden 'execute' method.
	 *
	 * @param $extensionName
	 * @param $pluginName
	 */
	protected function initialize($extensionName, $pluginName) {
		$this->configurationManager = $this->objectManager->get(ConfigurationManager::class);
		$this->persistenceManager = $this->objectManager->get(PersistenceManager::class);
		$this->typoscriptService = $this->objectManager->get(TypoScriptService::class);
		$this->configurationManager->setConfiguration(array('extensionName' => $extensionName, 'pluginName' => $pluginName));
		$this->settings = $this->configurationManager->getConfiguration(ConfigurationManagerInterface::CONFIGURATION_TYPE_SETTINGS);
		if(!$this->settings) {
			$configuration = $this->configurationManager->getConfiguration(ConfigurationManagerInterface::CONFIGURATION_TYPE_FULL_TYPOSCRIPT);
			$settings = $configuration['plugin.']['tx_'.strtolower($extensionName).'.']['settings.'];
			$this->settings = $this->typoscriptService->convertTypoScriptArrayToPlainArray($settings);
		}
	}
}

