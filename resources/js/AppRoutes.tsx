import { Navigate, Route, Routes } from 'react-router-dom';
import { GuestRoute, ProtectedRoute } from './auth/ProtectedRoute';
import { AppLayout } from './layout/AppLayout';
import { DashboardPage } from './pages/DashboardPage';
import { ForgotPasswordPage } from './pages/ForgotPasswordPage';
import { ImportUsersPage } from './pages/ImportUsersPage';
import { LoginPage } from './pages/LoginPage';
import { NotFoundPage } from './pages/NotFoundPage';
import { ProfilePage } from './pages/ProfilePage';
import { ResetPasswordPage } from './pages/ResetPasswordPage';
import { UserCreatePage, UserEditPage } from './pages/UserFormPage';
import { UsersPage } from './pages/UsersPage';
import { WelcomePage } from './pages/WelcomePage';

/**
 * Define las rutas de la aplicación.
 */
export function AppRoutes() {
    return (
        <Routes>
            <Route element={<GuestRoute />}>
                <Route path="/login" element={<LoginPage />} />
                <Route path="/forgot-password" element={<ForgotPasswordPage />} />
            </Route>
            <Route path="/reset-password" element={<ResetPasswordPage />} />

            <Route element={<ProtectedRoute />}>
                <Route element={<AppLayout />}>
                    <Route path="/welcome" element={<WelcomePage />} />
                    <Route path="/profile" element={<ProfilePage />} />

                    <Route element={<ProtectedRoute adminOnly />}>
                        <Route path="/dashboard" element={<DashboardPage />} />
                        <Route path="/users" element={<UsersPage />} />
                        <Route path="/users/new" element={<UserCreatePage />} />
                        <Route path="/users/:id/edit" element={<UserEditPage />} />
                        <Route path="/users/import" element={<ImportUsersPage />} />
                    </Route>

                    <Route path="*" element={<NotFoundPage />} />
                </Route>
            </Route>

            <Route path="/" element={<Navigate to="/welcome" replace />} />
        </Routes>
    );
}
