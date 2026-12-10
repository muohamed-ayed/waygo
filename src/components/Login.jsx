import React from 'react'
import { useNavigate } from 'react-router-dom'

function Login() {
  const navigate = useNavigate()

  const handleLogin = () => {
    navigate('/dashboard')
  }

  return (
    <div className="login-block">
      <button className="btn btn-primary login-btn" onClick={handleLogin}>Login</button>
    </div>
  )
}

export default Login
