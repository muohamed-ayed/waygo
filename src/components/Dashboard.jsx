import React from 'react'
import { Link, Outlet } from 'react-router-dom'

function Dashboard() {
  return (
    <div className="page">
      <div className="dash-head">
        <span className="route-meta">/dashboard</span>
        <h1 className="page-title">Dashboard page</h1>
        <p className="page-lede">Profile and settings open inside this page.</p>
      </div>
      <div className="row dash-row">
        {/* links to pages */}
        <div className="col-md-3 dash-nav">
           <Link className="dash-link" to="profile">Profile</Link>
           <Link className="dash-link" to="settings">Settings</Link>
        </div>
        {/* content */}
        <div className="col-md-9 dash-panel">
           <Outlet />
        </div>
    </div>
    </div>
  )
}

export default Dashboard
