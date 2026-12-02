<?php
/**
 * This class contains the default content formatting factory that must be used if you want
 * a formatting factory having the default settings.
 * @package     Content
 * @subpackage  Formatting
 * @copyright   &copy; 2005-2026 PHPBoost
 * @license     https://www.gnu.org/licenses/gpl-3.0.html GNU/GPL-3.0
 * @author      Benoit SAUTEL <ben.popeye@phpboost.com>
 * @version     PHPBoost 6.1 - last update: 2026 12 02
 * @since       PHPBoost 3.0 - 2009 12 20
 * @author      Julien BRISWALTER <j1.seth@phpboost.com>
 * @author      Sebastien LARTIGUE <babsolune@phpboost.com>
*/

class ContentFormattingService
{
	private mixed $default_factory = null;

	/** Returns the content formatting factory corresponding to the default configuration */
	public function get_default_factory(): mixed
	{
		if ($this->default_factory === null)
		{
			$factory = $this->create_factory($this->get_user_editor());
			if ($factory !== null)
			{
				$this->default_factory = $factory;
			}
		}
		return $this->default_factory;
	}

	/** Creates a factory for the given language */
	public function create_factory(string $language = ''): mixed
	{
		$editor = $this->get_existing_editor($language);
		return ContentFormattingProvidersService::create_factory($editor);
	}

	/**
	 * Returns the name of the editor of the current user (chosen in its profile).
	 * @return string The editor used by the current user.
	 */
	public function get_user_editor(): string
	{
		return AppContext::get_current_user()->get_editor();
	}

	/** Returns the parser to use in the default configuration */
	public function get_default_parser(): FormattingParser
	{
		$factory = $this->get_default_factory();
		return $factory !== null ? $factory->get_parser() : null;
	}

	/** Returns the unparser to use in the default configuration */
	public function get_default_unparser(): FormattingParser
	{
		$factory = $this->get_default_factory();
		return $factory !== null ? $factory->get_unparser() : null;
	}

	/** Returns the second parser to use in the default configuration */
	public function get_default_second_parser(): FormattingParser
	{
		$factory = $this->get_default_factory();
		return $factory !== null ? $factory->get_second_parser() : null;
	}

	/**
	 * Returns the editor displayer that you have to display beside the associated HTML textarea
	 * if you use the default configuration.
	 */
	public function get_default_editor(): ContentEditor
	{
		$factory = $this->get_default_factory();
		return $factory !== null ? $factory->get_editor() : null;
	}

	private function get_existing_editor(string $editor): string
	{
		$editors = $this->get_editors_identifier();
		if (in_array($editor, $editors, true))
		{
			return $editor;
		}

		$default_editor = ContentFormattingConfig::load()->get_default_editor();
		if (in_array($default_editor, $editors, true))
		{
			return $default_editor;
		}

		if (!empty($editors))
		{
			return $editors[0];
		}

		throw new RuntimeException('No content formatting editor is available.');
	}

	public function get_editors_identifier(): array
	{
		return array_keys(ContentFormattingProvidersService::get_editors());
	}

	public function get_available_editors(): array
	{
		$available_editors = [];
		foreach (ContentFormattingProvidersService::get_editors() as $id => $provider)
		{
			$available_editors[$id] = $provider->get_name();
		}
		return $available_editors;
	}

	public function uninstall_editor(string $id_module): mixed
	{
		$editors = $this->get_available_editors();

		if (in_array($id_module, $editors))
		{
			if (count($editors) > 1)
			{
				$default_editor = ContentFormattingConfig::load()->get_default_editor();

				if ($default_editor !== $id_module)
				{
					PersistenceContext::get_querier()->update(DB_TABLE_MEMBER, ['editor' => $default_editor],
						'WHERE editor=:old_editor', ['old_editor' => $id_module
					]);
				}
				else
                {
					return LangLoader::get_message('warning.is.default.editor', 'warning-lang');
                }
			}
			else
            {
				return LangLoader::get_message('warning.last.editor.installed', 'warning-lang');
            }
		}
        return null;
	}

	/**
	 * Returns the map of all the formatting types supported by the PHPBoost formatting editors and parsers.
	 * The keys of the map are the tags identifiers and the values the tags names.
	 * @return array The map
	 */
	public function get_available_tags(): array
	{
		$lang = LangLoader::get_all_langs();
		return [
			'b'              => $lang['editor.bold'],
			'i'              => $lang['editor.italic'],
			'u'              => $lang['editor.underline'],
			's'              => $lang['editor.strike'],
			'color'          => $lang['editor.color'],
			'bgcolor'        => $lang['editor.bgcolor'],
			'size'           => $lang['editor.size'],
			'font'           => $lang['editor.font'],
			'align'          => $lang['editor.align'],
			'float'          => $lang['editor.float'],
			'indent'         => $lang['editor.indent'],
			'sup'            => $lang['editor.sup'],
			'sub'            => $lang['editor.sub'],
			'title'          => $lang['editor.title'],
			'list'           => $lang['editor.list'],
			'table'          => $lang['editor.table'],
			'p'              => $lang['editor.paragraph'],
			'block'          => $lang['editor.block'],
			'container'      => $lang['editor.container'],
			'modal'          => $lang['editor.modal'],
			'fieldset'       => $lang['editor.fieldset'],
			'abbr'           => $lang['editor.abbr'],
			'quote'          => $lang['editor.quote'],
			'hide'           => $lang['editor.hide'],
			'member'         => $lang['editor.member'],
			'teaser'         => $lang['editor.teaser'],
			'moderator'      => $lang['editor.moderator'],
			'style'          => $lang['editor.style'],
			'line'           => $lang['editor.line'],
			'url'            => $lang['editor.url'],
			'mail'           => $lang['editor.email'],
			'wikipedia'      => $lang['editor.wikipedia'],
			'feed'           => $lang['editor.feed'],
			'anchor'         => $lang['editor.anchor'],
			'sound'          => $lang['editor.sound'],
			'movie'          => $lang['editor.movie'],
			'lightbox'       => $lang['editor.lightbox'],
			'img'            => $lang['editor.img'],
			'upload'         => $lang['editor.upload'],
			'smileys'        => $lang['editor.smileys'],
			'emoji'          => $lang['editor.emoji'],
			'fa'             => $lang['editor.fa'],
			'code'           => $lang['editor.code'],
			'math'           => $lang['editor.math'],
			'html'           => $lang['editor.html'],
			'charmap'        => $lang['editor.charmap'],
			'insertdatetime' => $lang['editor.date.time'],
		];
	}
}
?>
