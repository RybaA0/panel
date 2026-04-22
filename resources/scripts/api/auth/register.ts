import http from '@/api/http';

export interface RegisterResponse {
    complete: boolean;
    intended?: string;
}

export interface RegisterData {
    username: string;
    email: string;
    password: string;
    passwordConfirmation: string;
    nameFirst: string;
    nameLast: string;
    recaptchaData?: string | null;
}

export default (data: RegisterData): Promise<RegisterResponse> => {
    return new Promise((resolve, reject) => {
        http.get('/sanctum/csrf-cookie')
            .then(() =>
                http.post('/auth/register', {
                    username: data.username,
                    email: data.email,
                    password: data.password,
                    password_confirmation: data.passwordConfirmation,
                    name_first: data.nameFirst,
                    name_last: data.nameLast,
                    'g-recaptcha-response': data.recaptchaData,
                })
            )
            .then((response) => {
                if (!(response.data instanceof Object)) {
                    return reject(new Error('An error occurred while processing the registration request.'));
                }

                return resolve({
                    complete: response.data.data.complete,
                    intended: response.data.data.intended || undefined,
                });
            })
            .catch(reject);
    });
};