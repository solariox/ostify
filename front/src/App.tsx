import { Navigate, Route, Routes } from 'react-router'
import { RequirePlayer } from './components/RequirePlayer'
import { DiscoverPage } from './pages/DiscoverPage'
import { LoginPage } from './pages/LoginPage'
import { SoundtracksPage } from './pages/SoundtracksPage'

export function App() {
  return (
    <Routes>
      <Route path="/login" element={<LoginPage />} />
      <Route element={<RequirePlayer />}>
        <Route path="/" element={<SoundtracksPage />} />
        <Route path="/discover" element={<DiscoverPage />} />
      </Route>
      <Route path="*" element={<Navigate to="/" replace />} />
    </Routes>
  )
}
