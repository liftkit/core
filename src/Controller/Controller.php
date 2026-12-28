<?php

	/**
	 * See the composer.json file for information regarding the authorship and copyright of this file,
	 * or refer to or refer to https://packagist.org/packages/liftkit/core.
	 */


	namespace LiftKit\Controller;

	use LiftKit\Response\Response;
	use LiftKit\Response\StringResponse;

	use LiftKit\DependencyInjection\Container\Container;

	use LiftKit\Controller\Exception\InvalidResponse as InvalidResponseException;
	use LiftKit\Controller\Exception\InvalidMethod as InvalidMethodException;


	/**
	 * Abstract Controller Class
	 *
	 * This class defines an abstraction for a Controller. A controller acts as the gateway between a Request and a the business logic.
	 * A Router will execute a Request to determine which Controller action to take. Controller actions should be public methods
	 * which return a valid Response object, acting as the glue for an application.
	 *
	 * @api
	 *
	 * @package LiftKit\Controller
	 */
	abstract class Controller
	{
		/**
		 * Dependency injection container
		 *
		 * @api
		 *
		 * @var Container
		 */
		protected $container;


		/**
		 * Initializes object
		 *
		 * @param Container $container
		 */
		public function __construct (Container $container)
		{
			$this->container   = $container;
		}


		public function dispatch ($method, $args = array())
                  {
                          if (! $this->isRoutableAction($method)) {
                                  throw new InvalidMethodException('Invalid controller method ' . $method);
                          }

                          $response = call_user_func_array(
                                  array($this, $method),
                                  $args
                          );

                          if ($response instanceof Response) {
                                  return $response;
                          } else if (is_string($response)) {
                                  return new StringResponse($response);
                          } else {
                                  throw new InvalidResponseException('Invalid response.');
                          }
                  }


                  public function respondsTo ($method, $args = array())
                  {
                          return $this->isRoutableAction($method);
                  }


                  /**
                   * An action is routable only if it is a public, non-static, non-abstract,
                   * non-magic method that is not declared on this base class.
                   *
                   * Visibility must be checked with reflection: is_callable() and
                   * method_exists() are evaluated from inside the class hierarchy and
                   * therefore accept protected methods of subclasses.
                   *
                   * @param string $method
                   *
                   * @return bool
                   */
                  protected function isRoutableAction ($method)
                  {
                          if (! is_string($method) || ! preg_match('/^[A-Za-z][A-Za-z0-9_]*$/', $method)) {
                                  return false;
                          }

			if (in_array(strtolower($method), ['dispatch', 'isroutableaction', 'respondsto'], true)) {
				return false;
			}

                          if (! method_exists($this, $method)) {
                                  return false;
                          }

                          $reflection = new \ReflectionMethod($this, $method);

                          if (! $reflection->isPublic()
                                  || $reflection->isStatic()
                                  || $reflection->isAbstract()
                                  || $reflection->isConstructor()
                                  || $reflection->isDestructor()
                          ) {
                                  return false;
                          }

                          // dispatch(), respondsTo(), __construct() etc. are framework plumbing, never actions
                          if ($reflection->getDeclaringClass()->getName() === __CLASS__) {
                                  return false;
                          }

                          return true;
                  }	
	}

