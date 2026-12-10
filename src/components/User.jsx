import React from 'react'
import { useParams } from 'react-router-dom'

function User() {
  const { id } = useParams()

  return (
    <div className="page">
      <span className="route-meta">/user/:id</span>
      <h1 className="page-title user-title">Hello user your id is: {id}</h1>
    </div>
  )
}

export default User
