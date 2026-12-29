import type { User } from './user';

export type Auth = {
    /** Null while the visitor is a guest (e.g. on the login screen). */
    user: User | null;
};
