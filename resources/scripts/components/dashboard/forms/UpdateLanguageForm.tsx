import React, { useState } from 'react';
import { useTranslation } from 'react-i18next';
import { Actions, State, useStoreActions, useStoreState } from 'easy-peasy';
import tw from 'twin.macro';
import { ApplicationStore } from '@/state';
import { httpErrorToHuman } from '@/api/http';
import updateAccountLanguage from '@/api/account/updateAccountLanguage';
import { Button } from '@/components/elements/button/index';
import Select from '@/components/elements/Select';
import i18n from '@/i18n';

interface Language {
    code: string;
    name: string;
    flag: string;
}

const availableLanguages: Language[] = [
    { code: 'en', name: 'English', flag: '🇬🇧' },
    { code: 'pl', name: 'Polski', flag: '🇵🇱' },
];

export default () => {
    const { t } = useTranslation('dashboard/account');
    const user = useStoreState((state: State<ApplicationStore>) => state.user.data);
    const [language, setLanguage] = useState<string>(user?.language || 'en');
    const [isSubmitting, setIsSubmitting] = useState(false);

    const { clearFlashes, addFlash } = useStoreActions((actions: Actions<ApplicationStore>) => actions.flashes);
    const updateUserData = useStoreActions((actions: Actions<ApplicationStore>) => actions.user.updateUserData);

    const submit = (e: React.FormEvent) => {
        e.preventDefault();
        clearFlashes('account:language');
        setIsSubmitting(true);

        updateAccountLanguage(language)
            .then(() => {
                // Aktualizuj store użytkownika
                updateUserData({ language });
                
                // Zmień język i18n natychmiast
                i18n.changeLanguage(language);
                
                addFlash({
                    type: 'success',
                    key: 'account:language',
                    message: t('language.updated'),
                });
                
                // Automatyczne przeładowanie strony po 1 sekundzie
                setTimeout(() => {
                    window.location.reload();
                }, 1000);
            })
            .catch((error) =>
                addFlash({
                    type: 'error',
                    key: 'account:language',
                    title: 'Error',
                    message: httpErrorToHuman(error),
                })
            )
            .then(() => setIsSubmitting(false))
            .catch(() => setIsSubmitting(false));
    };

    return (
        <form onSubmit={submit} css={tw`m-0`}>
            <div css={tw`mb-6`}>
                <label htmlFor='language' css={tw`block text-sm font-medium mb-2`}>
                    {t('language.label')}
                </label>
                <Select id='language' name='language' value={language} onChange={(e: React.ChangeEvent<HTMLSelectElement>) => setLanguage(e.target.value)}>
                    {availableLanguages.map((lang) => (
                        <option key={lang.code} value={lang.code}>
                            {lang.flag} {lang.name}
                        </option>
                    ))}
                </Select>
                <p css={tw`text-xs text-gray-400 mt-2`}>
                    {t('language.description')}
                </p>
            </div>
            <div css={tw`mt-6`}>
                <Button type='submit' disabled={isSubmitting}>
                    {isSubmitting ? t('language.saving') : t('language.update_btn')}
                </Button>
            </div>
        </form>
    );
};